<?php

namespace App\Http\Controllers\Api\Customer;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreOrderRequest;
use App\Http\Requests\Customer\StoreReturnRequest;
use App\Http\Requests\Customer\StoreReviewRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ReturnRequestResource;
use App\Http\Resources\ReviewResource;
use App\Models\Order;
use App\Models\Review;
use App\Services\NotificationService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customer order lifecycle (UC-06/09/10/11, FR-6.*, FR-9.*, FR-10.*, FR-11.*).
 * Checkout delegates to OrderService; every read/write is ownership-scoped to
 * the authenticated customer. Returns and reviews enforce their business rules
 * (delivered + protection window; completed + one-per-order) with DomainException.
 */
class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * POST /orders — checkout the cart into one order per merchant (FR-6.*).
     * COD only. Delegates to OrderService::createFromCart which guards stock
     * and clears the cart transactionally.
     *
     * @throws DomainException
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $orders = $this->orders->createFromCart($request->user(), $request->deliveryData());

        $orders->each->load(['items', 'merchant.merchantProfile', 'statusHistory']);

        return response()->json([
            'data' => OrderResource::collection($orders),
        ], 201);
    }

    /**
     * GET /orders — the customer's order history, newest first (FR-9.*).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        $orders = $request->user()
            ->customerOrders()
            ->with(['items', 'merchant.merchantProfile', 'review', 'returnRequest'])
            ->withCount('items')
            ->latest('placed_at')
            ->paginate($perPage)
            ->withQueryString();

        return OrderResource::collection($orders)->response();
    }

    /**
     * GET /orders/{order} — full order detail. Ownership enforced.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwnership($request, $order);

        $order->load([
            'items',
            'merchant.merchantProfile',
            'driver',
            'statusHistory.changedBy',
            'latestDriverLocation',
            'review',
            'returnRequest',
        ]);

        return response()->json(['data' => new OrderResource($order)]);
    }

    /**
     * GET /orders/{order}/tracking — status history + latest driver location
     * (FR-9.3). Ownership enforced.
     */
    public function tracking(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwnership($request, $order);

        $order->load([
            'statusHistory.changedBy',
            'latestDriverLocation',
            'driver',
        ]);

        return response()->json([
            'data' => [
                'order_id' => $order->id,
                'code' => $order->code,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'status_history' => \App\Http\Resources\OrderStatusHistoryResource::collection($order->statusHistory),
                'driver_location' => $order->latestDriverLocation !== null
                    ? new \App\Http\Resources\DriverLocationResource($order->latestDriverLocation)
                    : null,
                'driver' => $order->driver !== null
                    ? ['id' => $order->driver->id, 'name' => $order->driver->name, 'phone' => $order->driver->phone]
                    : null,
            ],
        ]);
    }

    /**
     * POST /orders/{order}/return — open a buyer-protection dispute
     * (UC-10, FR-10.*). Allowed only while the order is delivered and inside the
     * protection window; otherwise a DomainException (422). Attaches images,
     * moves the order to under_review, and notifies the merchant.
     *
     * @throws DomainException
     */
    public function requestReturn(StoreReturnRequest $request, Order $order): JsonResponse
    {
        $this->authorizeOwnership($request, $order);

        if ($order->status !== OrderStatus::Delivered) {
            throw DomainException::make(__('messages.returns.not_delivered'));
        }

        if (! $order->withinBuyerProtection()) {
            throw DomainException::make(__('messages.returns.window_closed'));
        }

        if ($order->returnRequest()->exists()) {
            throw DomainException::make(__('messages.returns.already_open'));
        }

        $data = $request->validated();

        $return = DB::transaction(function () use ($order, $request, $data) {
            $return = $order->returnRequest()->create([
                'customer_id' => $order->customer_id,
                'reason' => $data['reason'],
                'description' => $data['description'] ?? null,
                'status' => ReturnStatus::UnderReview,
            ]);

            foreach ($request->file('images', []) as $image) {
                $path = $image->store('return_requests', 'public');
                $return->images()->create(['path' => $path]);
            }

            // Buyer protection freezes the order pending admin review (FR-10.*).
            $this->orders->transition(
                $order,
                OrderStatus::UnderReview,
                $request->user(),
                __('messages.returns.opened'),
            );

            return $return;
        });

        $return->load(['images', 'customer']);

        return response()->json([
            'data' => new ReturnRequestResource($return),
        ], 201);
    }

    /**
     * POST /orders/{order}/review — rate the merchant (UC-11, FR-11.*). Allowed
     * only on a completed order, one review per order; created as pending
     * moderation. Notifies the merchant.
     *
     * @throws DomainException
     */
    public function review(StoreReviewRequest $request, Order $order): JsonResponse
    {
        $this->authorizeOwnership($request, $order);

        if ($order->status !== OrderStatus::Completed) {
            throw DomainException::make(__('messages.reviews.not_completed'));
        }

        if ($order->review()->exists()) {
            throw DomainException::make(__('messages.reviews.already_reviewed'));
        }

        $data = $request->validated();

        /** @var Review $review */
        $review = $order->review()->create([
            'customer_id' => $order->customer_id,
            'merchant_id' => $order->merchant_id,
            'rating' => (int) $data['rating'],
            'comment' => $data['comment'] ?? null,
            'status' => ReviewStatus::Pending,
        ]);

        $order->loadMissing('merchant');
        if ($order->merchant !== null) {
            $this->notifications->notifyUser($order->merchant, 'new_review', [
                'title' => __('messages.reviews.notify_title'),
                'body' => __('messages.reviews.notify_body', ['code' => $order->code, 'rating' => $review->rating]),
                'data' => [
                    'order_id' => $order->id,
                    'review_id' => $review->id,
                    'rating' => (string) $review->rating,
                ],
            ]);
        }

        $review->load(['customer', 'merchant.merchantProfile']);

        return response()->json([
            'data' => new ReviewResource($review),
        ], 201);
    }

    /**
     * Guard that the authenticated customer owns the order (404 to avoid
     * leaking the existence of other customers' orders).
     */
    private function authorizeOwnership(Request $request, Order $order): void
    {
        abort_unless($order->customer_id === $request->user()->id, 404);
    }
}
