<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Exceptions\DomainException;
use App\Models\Bid;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Part;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Order lifecycle service (UC-06/09/14, FR-6.*, FR-9.*, FR-14.*).
 *
 *   createFromCart() — checkout: one Order per merchant, item snapshots,
 *                      totals from settings, unique RB-YYYY-###### code,
 *                      stock guard, first history row, merchant notified.
 *   createFromBid()  — reverse-auction fulfilment: single-item Order from an
 *                      accepted bid.
 *   transition()     — validated status change through OrderStatus's state
 *                      machine, history write, buyer-protection stamping, and
 *                      notification fan-out.
 */
class OrderService
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * Build one or more orders from the customer's cart, grouped by merchant.
     * COD only. Returns the created orders (one per distinct merchant).
     *
     * @param  array{delivery_address: string, delivery_city: string, delivery_latitude?: float|null, delivery_longitude?: float|null}  $delivery
     * @return Collection<int, Order>
     *
     * @throws DomainException  on empty cart or insufficient stock.
     */
    public function createFromCart(User $customer, array $delivery): Collection
    {
        $cartItems = $customer->cartItems()
            ->with(['part.merchant'])
            ->get();

        if ($cartItems->isEmpty()) {
            throw DomainException::make(__('messages.orders.cart_empty'));
        }

        // Validate every line before writing anything (all-or-nothing checkout).
        foreach ($cartItems as $item) {
            $part = $item->part;

            if ($part === null || $part->status !== PartStatus::Active) {
                throw DomainException::make(
                    __('messages.orders.item_unavailable', ['item' => $part?->title ?? '#'.$item->part_id]),
                    ['cart' => [__('messages.orders.item_unavailable', ['item' => $part?->title ?? ''])]],
                );
            }

            if ($item->quantity < 1 || $part->stock < $item->quantity) {
                throw DomainException::make(
                    __('messages.orders.insufficient_stock', ['item' => $part->title]),
                    ['cart' => [__('messages.orders.insufficient_stock', ['item' => $part->title])]],
                );
            }
        }

        $deliveryFee = (float) Setting::get('delivery_fee', 0);

        /** @var Collection<int, Order> $orders */
        $orders = collect();

        DB::transaction(function () use ($cartItems, $customer, $delivery, $deliveryFee, &$orders) {
            $groups = $cartItems->groupBy(fn ($item) => $item->part->merchant_id);

            foreach ($groups as $merchantId => $items) {
                $subtotal = 0.0;
                foreach ($items as $item) {
                    $subtotal += (float) $item->part->price * $item->quantity;
                }
                $subtotal = round($subtotal, 2);
                $total = round($subtotal + $deliveryFee, 2);

                /** @var Order $order */
                $order = Order::create([
                    'code' => $this->generateCode(),
                    'customer_id' => $customer->id,
                    'merchant_id' => (int) $merchantId,
                    'driver_id' => null,
                    'status' => OrderStatus::Pending,
                    'payment_method' => 'cod',
                    'subtotal' => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'total' => $total,
                    'delivery_address' => $delivery['delivery_address'],
                    'delivery_city' => $delivery['delivery_city'],
                    'delivery_latitude' => $delivery['delivery_latitude'] ?? null,
                    'delivery_longitude' => $delivery['delivery_longitude'] ?? null,
                    'cod_collected' => false,
                    'placed_at' => now(),
                ]);

                foreach ($items as $item) {
                    $order->items()->create([
                        'part_id' => $item->part_id,
                        'title_snapshot' => $item->part->title,
                        'price_snapshot' => $item->part->price,
                        'quantity' => $item->quantity,
                    ]);

                    $this->decrementStock($item->part, $item->quantity);
                }

                $this->recordHistory($order, OrderStatus::Pending, $customer->id, __('messages.orders.placed'));

                $orders->push($order);
            }

            // Clear only the cart items that were converted into orders.
            $customer->cartItems()
                ->whereIn('id', $cartItems->pluck('id'))
                ->delete();
        });

        // Notify each merchant after the transaction commits.
        foreach ($orders as $order) {
            $order->loadMissing('merchant');
            if ($order->merchant) {
                $this->notifications->send($order->merchant, new OrderStatusNotification($order));
            }
        }

        return $orders;
    }

    /**
     * Create an order fulfilling an accepted bid (FR-7.4/13.4). Single line
     * item snapshotting the bid price; no cart involved.
     *
     * @throws DomainException  when the bid's request lacks a customer.
     */
    public function createFromBid(Bid $bid): Order
    {
        $bid->loadMissing(['partRequest.customer', 'merchant']);
        $request = $bid->partRequest;

        if ($request === null || $request->customer === null) {
            throw DomainException::make(__('messages.orders.bid_request_missing'));
        }

        $customer = $request->customer;
        $deliveryFee = (float) Setting::get('delivery_fee', 0);
        $subtotal = round((float) $bid->price, 2);
        $total = round($subtotal + $deliveryFee, 2);

        /** @var Order $order */
        $order = DB::transaction(function () use ($bid, $request, $customer, $deliveryFee, $subtotal, $total) {
            $order = Order::create([
                'code' => $this->generateCode(),
                'customer_id' => $customer->id,
                'merchant_id' => $bid->merchant_id,
                'driver_id' => null,
                'status' => OrderStatus::Pending,
                'payment_method' => 'cod',
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $total,
                // The customer confirms delivery details on their profile; seed
                // from the request's context, editable before dispatch.
                'delivery_address' => '',
                'delivery_city' => '',
                'delivery_latitude' => null,
                'delivery_longitude' => null,
                'cod_collected' => false,
                'placed_at' => now(),
            ]);

            $order->items()->create([
                'part_id' => null,
                'title_snapshot' => $request->part_name,
                'price_snapshot' => $bid->price,
                'quantity' => 1,
            ]);

            $this->recordHistory($order, OrderStatus::Pending, $customer->id, __('messages.orders.from_bid'));

            return $order;
        });

        $order->loadMissing('merchant');
        if ($order->merchant) {
            $this->notifications->send($order->merchant, new OrderStatusNotification($order));
        }

        return $order;
    }

    /**
     * Transition an order to the next status, enforcing the state machine
     * (OrderStatus::canTransitionTo), writing history, stamping the buyer
     * protection window on delivery, and notifying the relevant parties.
     *
     * @throws DomainException  on an illegal transition.
     */
    public function transition(Order $order, OrderStatus $next, ?User $actor = null, ?string $note = null): Order
    {
        $current = $order->status;

        if ($current === $next) {
            return $order; // Idempotent no-op.
        }

        if (! $current->canTransitionTo($next)) {
            throw DomainException::make(__('messages.orders.illegal_transition', [
                'from' => $current->label(),
                'to' => $next->label(),
            ]));
        }

        DB::transaction(function () use ($order, $next, $actor, $note) {
            $order->status = $next;

            // Buyer-protection window opens at delivery (FR-10.*), computed
            // from the configurable buyer_protection_hours setting.
            if ($next === OrderStatus::Delivered) {
                $hours = (int) Setting::get('buyer_protection_hours', 72);
                $order->buyer_protection_until = now()->addHours($hours);
            }

            $order->save();

            $this->recordHistory($order, $next, $actor?->id, $note);
        });

        $this->fanOutNotifications($order, $note);

        return $order;
    }

    /**
     * Generate a globally-unique order code in the form RB-YYYY-######.
     */
    public function generateCode(): string
    {
        $year = now()->format('Y');

        do {
            $code = sprintf('RB-%s-%06d', $year, random_int(0, 999999));
        } while (Order::where('code', $code)->exists());

        return $code;
    }

    /**
     * Persist an order_status_history row (drives tracking + notifications).
     */
    protected function recordHistory(Order $order, OrderStatus $status, ?int $changedBy, ?string $note): OrderStatusHistory
    {
        return OrderStatusHistory::create([
            'order_id' => $order->id,
            'status' => $status,
            'note' => $note,
            'changed_by' => $changedBy,
            'created_at' => now(),
        ]);
    }

    /**
     * Guarded stock decrement — flips the listing to out_of_stock/sold when
     * depleted so it leaves the customer-facing catalog (FR-12.5).
     */
    protected function decrementStock(Part $part, int $quantity): void
    {
        $part->stock = max(0, $part->stock - $quantity);

        if ($part->stock === 0) {
            $part->status = PartStatus::OutOfStock;
        }

        $part->save();
    }

    /**
     * Fire OrderStatusNotification to the parties who care about this change:
     * always the customer, plus the merchant/driver where relevant.
     */
    protected function fanOutNotifications(Order $order, ?string $note): void
    {
        $order->loadMissing(['customer', 'merchant', 'driver']);

        $recipients = collect([$order->customer, $order->merchant, $order->driver])
            ->filter()
            ->unique('id');

        foreach ($recipients as $recipient) {
            $this->notifications->send($recipient, new OrderStatusNotification($order, $note));
        }
    }
}
