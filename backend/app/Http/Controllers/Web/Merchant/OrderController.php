<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Merchant order fulfilment (UC-14 / FR-14.*).
 *
 * Transitions honour the state machine defined on App\Enums\OrderStatus and each
 * write appends an order_status_history row (which drives customer notifications).
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $sortable = ['code', 'status', 'total', 'placed_at'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'placed_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $query = Order::where('merchant_id', $request->user()->id)
            ->with(['customer', 'items']);

        if ($status = $request->query('status')) {
            if (in_array($status, array_column(OrderStatus::cases(), 'value'), true)) {
                $query->where('status', $status);
            }
        }

        if ($term = trim((string) $request->query('q', ''))) {
            $query->where('code', 'like', "%{$term}%");
        }

        $orders = $query->orderBy($sort, $dir)->paginate(12)->withQueryString();

        $statuses = OrderStatus::cases();

        return view('merchant.orders.index', compact('orders', 'sort', 'dir', 'statuses'));
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOwner($request, $order);

        $order->load([
            'customer', 'driver', 'items.part.primaryImage',
            'statusHistory.changedBy', 'returnRequest',
        ]);

        return view('merchant.orders.show', compact('order'));
    }

    public function accept(Request $request, Order $order): RedirectResponse
    {
        return $this->transition($request, $order, OrderStatus::Accepted, __('Order accepted.'));
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $note = trim((string) $request->input('note')) ?: null;

        return $this->transition($request, $order, OrderStatus::Rejected, __('Order rejected.'), $note);
    }

    public function ready(Request $request, Order $order): RedirectResponse
    {
        return $this->transition(
            $request, $order, OrderStatus::ReadyForPickup, __('Order marked ready for pickup.')
        );
    }

    // ---------------------------------------------------------------------

    private function transition(
        Request $request,
        Order $order,
        OrderStatus $target,
        string $success,
        ?string $note = null,
    ): RedirectResponse {
        $this->authorizeOwner($request, $order);

        if (! $order->status->canTransitionTo($target)) {
            return back()->with('error', __('This order cannot move from :from to :to.', [
                'from' => $order->status->label(),
                'to' => $target->label(),
            ]));
        }

        DB::transaction(function () use ($request, $order, $target, $note) {
            $order->status = $target;
            $order->save();

            $order->statusHistory()->create([
                'status' => $target,
                'note' => $note,
                'changed_by' => $request->user()->id,
                'created_at' => now(),
            ]);
        });

        return back()->with('success', $success);
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->merchant_id === $request->user()->id, 403);
    }
}
