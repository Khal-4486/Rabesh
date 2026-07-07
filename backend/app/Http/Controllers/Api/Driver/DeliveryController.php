<?php

namespace App\Http\Controllers\Api\Driver;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Driver\AcceptDeliveryRequest;
use App\Http\Requests\Driver\PushLocationRequest;
use App\Http\Requests\Driver\UpdateDeliveryStatusRequest;
use App\Http\Resources\DriverLocationResource;
use App\Http\Resources\OrderResource;
use App\Models\DriverLocation;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Driver delivery workflow (UC-15, FR-15.*). A driver sees the unassigned pool
 * of ready-for-pickup orders plus their own active deliveries, claims a task,
 * advances its status, and streams live GPS pings for customer tracking. Every
 * write re-checks that the order belongs to the driver (via the FormRequests);
 * status changes go through OrderService::transition() for history +
 * notifications.
 */
class DeliveryController extends Controller
{
    /**
     * The driver's delivery board (FR-15.1): unclaimed orders ready for pickup
     * plus this driver's own assigned/active orders. Returned as two lists.
     */
    public function index(Request $request): JsonResponse
    {
        $driver = $request->user();

        $available = Order::query()
            ->whereNull('driver_id')
            ->where('status', OrderStatus::ReadyForPickup->value)
            ->with(['customer', 'merchant.merchantProfile', 'items'])
            ->withCount('items')
            ->latest('placed_at')
            ->get();

        $mine = $driver->driverOrders()
            ->whereIn('status', [
                OrderStatus::ReadyForPickup->value,
                OrderStatus::OutForDelivery->value,
                OrderStatus::Delivered->value,
            ])
            ->with(['customer', 'merchant.merchantProfile', 'items', 'latestDriverLocation'])
            ->withCount('items')
            ->latest('placed_at')
            ->get();

        return response()->json([
            'data' => [
                'available' => OrderResource::collection($available),
                'assigned' => OrderResource::collection($mine),
            ],
        ]);
    }

    /**
     * Claim an unassigned ready-for-pickup order (FR-15.2). Sets driver_id; the
     * order stays ready_for_pickup until the driver reports pickup via
     * updateStatus. authorize() guarantees the order is claimable.
     */
    public function accept(AcceptDeliveryRequest $request, Order $order): JsonResponse
    {
        $order->forceFill(['driver_id' => $request->user()->id])->save();

        return response()->json(['data' => new OrderResource($this->loadOrder($order->refresh()))]);
    }

    /**
     * Advance a claimed delivery (FR-15.4). "picked_up" and "out_for_delivery"
     * both move ready_for_pickup → out_for_delivery; "delivered" moves
     * out_for_delivery → delivered and stamps cod_collected. All transitions go
     * through OrderService so history is written and the customer + merchant are
     * notified.
     */
    public function updateStatus(UpdateDeliveryStatusRequest $request, Order $order, OrderService $orders): JsonResponse
    {
        $data = $request->validated();

        // The order status machine has no distinct "picked_up" state — pickup
        // is the ready_for_pickup → out_for_delivery hand-off.
        $target = match ($data['status']) {
            'picked_up', OrderStatus::OutForDelivery->value => OrderStatus::OutForDelivery,
            OrderStatus::Delivered->value => OrderStatus::Delivered,
        };

        if ($target === OrderStatus::Delivered && array_key_exists('cod_collected', $data)) {
            $order->forceFill(['cod_collected' => (bool) $data['cod_collected']])->save();
        }

        $note = match ($target) {
            OrderStatus::OutForDelivery => 'Order picked up and out for delivery.',
            OrderStatus::Delivered => 'Order delivered to the customer.',
            default => null,
        };

        $orders->transition($order, $target, $request->user(), $note);

        return response()->json(['data' => new OrderResource($this->loadOrder($order->refresh()))]);
    }

    /**
     * Record a live GPS ping for the delivery (FR-9.3/15.3). Written to
     * driver_locations; the latest ping surfaces on the customer's order
     * tracking while the order is out for delivery.
     */
    public function pushLocation(PushLocationRequest $request, Order $order): JsonResponse
    {
        $data = $request->validated();

        $location = DriverLocation::create([
            'order_id' => $order->id,
            'driver_id' => $request->user()->id,
            'latitude' => $data['lat'],
            'longitude' => $data['lng'],
            'recorded_at' => now(),
        ]);

        return response()->json(['data' => new DriverLocationResource($location)], 201);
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
            'latestDriverLocation',
        ]);
    }
}
