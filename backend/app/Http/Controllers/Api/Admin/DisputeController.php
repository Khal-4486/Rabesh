<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DisputeDecisionRequest;
use App\Http\Resources\ReturnRequestResource;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Notifications\DisputeDecisionNotification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Buyer-protection dispute resolution API (UC-17 / FR-17.1/17.2).
 *
 * Approving a return refunds the buyer and cancels the order; rejecting it
 * upholds the sale and returns the order to completed. Both write an
 * order_status_history row, notify the parties (DisputeDecisionNotification),
 * and record an audit_logs entry (SRS §2.14.3).
 */
class DisputeController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * Open disputes queue — return requests still under review (FR-17.1).
     */
    public function index(Request $request): JsonResponse
    {
        $query = ReturnRequest::query()
            ->with(['order.merchant.merchantProfile', 'order.customer', 'customer', 'images', 'resolver']);

        $status = (string) $request->query('status', ReturnStatus::UnderReview->value);
        if (in_array($status, array_column(ReturnStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        $disputes = $query->latest()->paginate($perPage)->withQueryString();

        return ReturnRequestResource::collection($disputes)->response();
    }

    /**
     * Approve a return → refund the buyer and cancel the order (FR-17.2).
     */
    public function approve(DisputeDecisionRequest $request, ReturnRequest $dispute): JsonResponse
    {
        if ($dispute->status !== ReturnStatus::UnderReview) {
            return response()->json([
                'data' => new ReturnRequestResource($this->loadDispute($dispute)),
                'message' => __('This dispute has already been resolved.'),
            ]);
        }

        $note = $request->validated('note');

        DB::transaction(function () use ($request, $dispute, $note) {
            $dispute->status = ReturnStatus::Approved;
            $dispute->resolved_by = $request->user()->id;
            $dispute->resolution_note = $note;
            $dispute->save();

            // Approved return → refund the buyer and cancel the order.
            $this->settleOrder($request, $dispute->order, OrderStatus::Cancelled, __('Return approved — order refunded.'));
        });

        AuditLog::record(
            $request->user()->id,
            'dispute.approved',
            $dispute,
            array_filter(['order_id' => $dispute->order_id, 'note' => $note], fn ($v) => $v !== null),
            $request->ip(),
        );

        $this->notifyParties($dispute);

        return response()->json([
            'data' => new ReturnRequestResource($this->loadDispute($dispute)),
            'message' => __('Return request approved.'),
        ]);
    }

    /**
     * Reject a return → uphold the sale, order returns to completed (FR-17.2).
     */
    public function reject(DisputeDecisionRequest $request, ReturnRequest $dispute): JsonResponse
    {
        if ($dispute->status !== ReturnStatus::UnderReview) {
            return response()->json([
                'data' => new ReturnRequestResource($this->loadDispute($dispute)),
                'message' => __('This dispute has already been resolved.'),
            ]);
        }

        $note = (string) $request->validated('note');

        DB::transaction(function () use ($request, $dispute, $note) {
            $dispute->status = ReturnStatus::Rejected;
            $dispute->resolved_by = $request->user()->id;
            $dispute->resolution_note = $note;
            $dispute->save();

            // Rejected return → the sale stands, order returns to completed.
            $this->settleOrder($request, $dispute->order, OrderStatus::Completed, __('Return rejected — order upheld.'));
        });

        AuditLog::record(
            $request->user()->id,
            'dispute.rejected',
            $dispute,
            ['order_id' => $dispute->order_id, 'note' => $note],
            $request->ip(),
        );

        $this->notifyParties($dispute);

        return response()->json([
            'data' => new ReturnRequestResource($this->loadDispute($dispute)),
            'message' => __('Return request rejected.'),
        ]);
    }

    /**
     * Move the order to its post-dispute status and record it in history.
     * Defensive no-op when the order is missing or already at the target.
     */
    private function settleOrder(Request $request, ?Order $order, OrderStatus $target, string $note): void
    {
        if ($order === null || $order->status === $target) {
            return;
        }

        $order->status = $target;
        $order->save();

        $order->statusHistory()->create([
            'status' => $target,
            'note' => $note,
            'changed_by' => $request->user()->id,
            'created_at' => now(),
        ]);
    }

    /**
     * Notify the customer (who opened the dispute) and the merchant of the
     * decision (FR-17.2). The customer is the primary DisputeDecision recipient.
     */
    private function notifyParties(ReturnRequest $dispute): void
    {
        $dispute->loadMissing(['customer', 'order.merchant']);

        if ($dispute->customer) {
            $this->notifications->send($dispute->customer, new DisputeDecisionNotification($dispute));
        }

        $merchant = $dispute->order?->merchant;
        if ($merchant && $merchant->id !== $dispute->customer_id) {
            $this->notifications->send($merchant, new DisputeDecisionNotification($dispute));
        }
    }

    /**
     * Eager-load the relations ReturnRequestResource renders for a response.
     */
    private function loadDispute(ReturnRequest $dispute): ReturnRequest
    {
        return $dispute->load([
            'order.merchant.merchantProfile', 'order.customer', 'customer', 'images', 'resolver',
        ]);
    }
}
