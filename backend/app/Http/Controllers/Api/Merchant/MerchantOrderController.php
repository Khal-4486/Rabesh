<?php

namespace App\Http\Controllers\Api\Merchant;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\OrderTransitionRequest;
use App\Http\Requests\Merchant\RejectOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Merchant order fulfilment (UC-14, FR-14.*). Scoped strictly to orders that
 * belong to the authenticated merchant. All status changes go through
 * OrderService::transition(), which enforces the state machine, writes history,
 * and fans out notifications to the customer (and driver where relevant).
 */
class MerchantOrderController extends Controller
{
    /**
     * Paginated incoming orders for this merchant (FR-14.1), newest first.
     * Optional `?status=` filter.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        $query = $request->user()
            ->merchantOrders()
            ->with(['customer', 'driver', 'items'])
            ->withCount('items')
            ->latest('placed_at');

        if ($request->filled('status')) {
            $status = (string) $request->string('status');
            if (in_array($status, array_map(fn ($s) => $s->value, OrderStatus::cases()), true)) {
                $query->where('status', $status);
            }
        }

        $orders = $query->paginate($perPage);

        return OrderResource::collection($orders)->response();
    }

    /**
     * Full detail of one of the merchant's orders.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwnership($request, $order);

        return response()->json(['data' => new OrderResource($this->loadOrder($order))]);
    }

    /**
     * Accept a pending order (FR-14.2): pending → accepted.
     */
    public function accept(OrderTransitionRequest $request, Order $order, OrderService $orders): JsonResponse
    {
        $orders->transition(
            $order,
            OrderStatus::Accepted,
            $request->user(),
            'Order accepted by the merchant.',
        );

        return response()->json(['data' => new OrderResource($this->loadOrder($order->refresh()))]);
    }

    /**
     * Reject a pending order (FR-14.2): pending → rejected, recording the
     * optional reason on the status-history note.
     */
    public function reject(RejectOrderRequest $request, Order $order, OrderService $orders): JsonResponse
    {
        $reason = $request->validated()['reason'] ?? null;
        $note = $reason !== null && $reason !== ''
            ? 'Order rejected: '.$reason
            : 'Order rejected by the merchant.';

        $orders->transition($order, OrderStatus::Rejected, $request->user(), $note);

        return response()->json(['data' => new OrderResource($this->loadOrder($order->refresh()))]);
    }

    /**
     * Mark an accepted order ready for pickup (FR-14.3): accepted →
     * ready_for_pickup, making it available for drivers to claim.
     */
    public function ready(OrderTransitionRequest $request, Order $order, OrderService $orders): JsonResponse
    {
        $orders->transition(
            $order,
            OrderStatus::ReadyForPickup,
            $request->user(),
            'Order is ready for pickup.',
        );

        return response()->json(['data' => new OrderResource($this->loadOrder($order->refresh()))]);
    }

    /**
     * Eager-load the relations OrderResource renders.
     */
    protected function loadOrder(Order $order): Order
    {
        return $order->load([
            'customer',
            'merchant.merchantProfile',
            'driver',
            'items',
            'statusHistory',
        ]);
    }

    /**
     * Guard read-only routes that use plain route-model binding.
     */
    protected function authorizeOwnership(Request $request, Order $order): void
    {
        abort_unless($order->merchant_id === $request->user()->id, 403, 'This order does not belong to you.');
    }
}
