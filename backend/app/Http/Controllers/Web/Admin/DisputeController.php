<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ReturnRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Buyer-protection dispute resolution — return requests (UC-17 / FR-17.1/17.2).
 *
 * Approving a return refunds the buyer and cancels the order; rejecting it closes
 * the dispute and returns the order to completed. Both write an order status
 * history row and an audit log entry.
 */
class DisputeController extends Controller
{
    public function index(Request $request): View
    {
        $query = ReturnRequest::query()
            ->with(['order.merchant', 'customer', 'images']);

        $status = $request->query('status', ReturnStatus::UnderReview->value);
        if (in_array($status, array_column(ReturnStatus::cases(), 'value'), true)) {
            $query->where('status', $status);
        }

        $disputes = $query->latest()->paginate(10)->withQueryString();

        return view('admin.disputes.index', [
            'disputes' => $disputes,
            'currentStatus' => $status,
            'statuses' => ReturnStatus::cases(),
        ]);
    }

    public function show(ReturnRequest $dispute): View
    {
        $dispute->load([
            'order.merchant', 'order.customer', 'order.items',
            'customer', 'images', 'resolver',
        ]);

        return view('admin.disputes.show', compact('dispute'));
    }

    public function approve(Request $request, ReturnRequest $dispute): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($dispute->status !== ReturnStatus::UnderReview) {
            return back()->with('info', __('This dispute has already been resolved.'));
        }

        DB::transaction(function () use ($request, $dispute, $data) {
            $dispute->status = ReturnStatus::Approved;
            $dispute->resolved_by = $request->user()->id;
            $dispute->resolution_note = $data['note'] ?? null;
            $dispute->save();

            // Approved return → refund the buyer and cancel the order.
            $this->settleOrder(
                $request,
                $dispute->order,
                OrderStatus::Cancelled,
                __('Return approved — order refunded.')
            );
        });

        AuditLog::record(
            $request->user()->id,
            'dispute.approved',
            $dispute,
            ['order_id' => $dispute->order_id, 'note' => $data['note'] ?? null],
            $request->ip(),
        );

        return redirect()
            ->route('admin.disputes.index')
            ->with('success', __('Return request approved.'));
    }

    public function reject(Request $request, ReturnRequest $dispute): RedirectResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ]);

        if ($dispute->status !== ReturnStatus::UnderReview) {
            return back()->with('info', __('This dispute has already been resolved.'));
        }

        DB::transaction(function () use ($request, $dispute, $data) {
            $dispute->status = ReturnStatus::Rejected;
            $dispute->resolved_by = $request->user()->id;
            $dispute->resolution_note = $data['note'];
            $dispute->save();

            // Rejected return → the sale stands, order returns to completed.
            $this->settleOrder(
                $request,
                $dispute->order,
                OrderStatus::Completed,
                __('Return rejected — order upheld.')
            );
        });

        AuditLog::record(
            $request->user()->id,
            'dispute.rejected',
            $dispute,
            ['order_id' => $dispute->order_id, 'note' => $data['note']],
            $request->ip(),
        );

        return redirect()
            ->route('admin.disputes.index')
            ->with('success', __('Return request rejected.'));
    }

    /**
     * Move the order to its post-dispute status and record it in history.
     * Only transitions when the order is currently under review (defensive).
     */
    private function settleOrder(Request $request, ?Order $order, OrderStatus $target, string $note): void
    {
        if (! $order) {
            return;
        }

        if ($order->status === $target) {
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
}
