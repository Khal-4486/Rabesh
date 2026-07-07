<?php

namespace App\Services;

use App\Enums\BidStatus;
use App\Enums\PartCondition;
use App\Enums\PartRequestStatus;
use App\Exceptions\DomainException;
use App\Models\Bid;
use App\Models\Order;
use App\Models\PartRequest;
use App\Models\User;
use App\Notifications\NewBidNotification;
use Illuminate\Support\Facades\DB;

/**
 * Reverse-auction bidding (UC-07/13, FR-7.*, FR-13.*).
 *
 *   submit() — a merchant places a bid on an OPEN part request; notifies the
 *              requesting customer.
 *   accept() — the customer accepts a bid: the winning bid is marked accepted,
 *              all rivals rejected, the request fulfilled, and an order created
 *              via OrderService::createFromBid().
 */
class BidService
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * Submit a merchant bid against an open part request.
     *
     * @param  array{price: float|string, condition: string, availability: string, photo_path?: string|null}  $data
     *
     * @throws DomainException  when the request no longer accepts bids.
     */
    public function submit(PartRequest $partRequest, User $merchant, array $data): Bid
    {
        if (! $partRequest->status->acceptsBids()) {
            throw DomainException::make(__('messages.bids.request_closed'));
        }

        if ($partRequest->expires_at !== null && now()->greaterThan($partRequest->expires_at)) {
            throw DomainException::make(__('messages.bids.request_expired'));
        }

        /** @var Bid $bid */
        $bid = Bid::create([
            'part_request_id' => $partRequest->id,
            'merchant_id' => $merchant->id,
            'price' => $data['price'],
            'condition' => $data['condition'] instanceof PartCondition
                ? $data['condition']
                : PartCondition::from($data['condition']),
            'availability' => $data['availability'],
            'photo_path' => $data['photo_path'] ?? null,
            'status' => BidStatus::Submitted,
        ]);

        // Notify the customer who posted the request (FR-7.2).
        $partRequest->loadMissing('customer');
        if ($partRequest->customer) {
            $bid->setRelation('partRequest', $partRequest);
            $this->notifications->send($partRequest->customer, new NewBidNotification($bid));
        }

        return $bid;
    }

    /**
     * Accept a bid: mark it accepted, reject rival bids, fulfil the request,
     * and create the resulting order.
     *
     * @throws DomainException  when the bid or its request is not in an
     *                          acceptable state.
     */
    public function accept(Bid $bid): Order
    {
        $bid->loadMissing('partRequest');
        $request = $bid->partRequest;

        if ($request === null) {
            throw DomainException::make(__('messages.bids.request_missing'));
        }

        if (! $request->status->acceptsBids()) {
            throw DomainException::make(__('messages.bids.request_closed'));
        }

        if ($bid->status !== BidStatus::Submitted) {
            throw DomainException::make(__('messages.bids.already_resolved'));
        }

        $order = DB::transaction(function () use ($bid, $request) {
            // Winner.
            $bid->status = BidStatus::Accepted;
            $bid->save();

            // Reject every other bid on the same request.
            Bid::where('part_request_id', $request->id)
                ->where('id', '!=', $bid->id)
                ->where('status', BidStatus::Submitted->value)
                ->update(['status' => BidStatus::Rejected->value]);

            // Close the request.
            $request->status = PartRequestStatus::Fulfilled;
            $request->save();

            // Delegate order creation to the order service.
            return $this->orders->createFromBid($bid);
        });

        return $order;
    }
}
