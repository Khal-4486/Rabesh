<?php

namespace App\Http\Controllers\Api\Merchant;

use App\Enums\PartRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\SubmitBidRequest;
use App\Http\Resources\BidResource;
use App\Http\Resources\PartRequestResource;
use App\Models\PartRequest;
use App\Services\BidService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Merchant view of the reverse-auction (UC-13, FR-13.*). Surfaces open part
 * requests that match the merchant's inventory categories and lets the merchant
 * submit a competing bid. Bid business rules (open/expired guard, customer
 * notification) live in BidService::submit().
 */
class MerchantPartRequestController extends Controller
{
    /**
     * Open part requests relevant to this merchant (FR-13.1): requests whose
     * category matches a category the merchant already lists in, plus
     * category-less requests. Requests the merchant has already bid on are
     * excluded. Expired-but-still-open requests are filtered out.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));
        $merchant = $request->user();

        $categoryIds = $merchant->parts()
            ->select('category_id')
            ->distinct()
            ->pluck('category_id')
            ->filter()
            ->all();

        $query = PartRequest::query()
            ->where('status', PartRequestStatus::Open->value)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->whereDoesntHave('bids', function ($q) use ($merchant) {
                $q->where('merchant_id', $merchant->id);
            })
            ->with(['category', 'vehicle.make', 'vehicle.model', 'customer'])
            ->withCount('bids')
            ->latest();

        // Prioritise requests matching the merchant's categories; if the
        // merchant has no listings yet, show all open requests.
        if (! empty($categoryIds)) {
            $query->where(function ($q) use ($categoryIds) {
                $q->whereIn('category_id', $categoryIds)
                    ->orWhereNull('category_id');
            });
        }

        $requests = $query->paginate($perPage);

        return PartRequestResource::collection($requests)->response();
    }

    /**
     * Submit a bid on an open request (FR-13.2). Delegates to BidService, which
     * rejects closed/expired requests via DomainException and notifies the
     * requesting customer. An optional reference photo is stored on the
     * `public` disk.
     */
    public function submitBid(SubmitBidRequest $request, PartRequest $partRequest, BidService $bids): JsonResponse
    {
        $data = $request->validated();

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('bids/'.$partRequest->id, 'public');
        }

        $bid = $bids->submit($partRequest, $request->user(), [
            'price' => $data['price'],
            'condition' => $data['condition'],
            'availability' => $data['availability'],
            'photo_path' => $photoPath,
        ]);

        return response()->json([
            'data' => new BidResource($bid->load('merchant.merchantProfile')),
        ], 201);
    }
}
