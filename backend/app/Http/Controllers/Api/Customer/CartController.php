<?php

namespace App\Http\Controllers\Api\Customer;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCartItemRequest;
use App\Http\Requests\Customer\UpdateCartItemRequest;
use App\Http\Resources\PartResource;
use App\Models\CartItem;
use App\Models\Part;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Shopping cart (UC-06, FR-6.1). Scoped to the authenticated customer: every
 * read and write targets only that customer's own cart_items. Purchasability
 * and stock are guarded on add/update so checkout (OrderService) never faces a
 * surprise.
 */
class CartController extends Controller
{
    /**
     * GET /cart — the customer's cart with line totals and a grand total.
     */
    public function index(Request $request): JsonResponse
    {
        $items = $request->user()
            ->cartItems()
            ->with(['part.category', 'part.images', 'part.merchant.merchantProfile'])
            ->latest()
            ->get();

        return response()->json([
            'data' => [
                'items' => $items->map(fn (CartItem $item) => $this->lineToArray($item))->all(),
                'total_items' => (int) $items->sum('quantity'),
                'subtotal' => number_format($this->subtotal($items), 2, '.', ''),
            ],
        ]);
    }

    /**
     * POST /cart — add a part (or bump its quantity). Guards purchasable/stock.
     *
     * @throws DomainException
     */
    public function store(StoreCartItemRequest $request): JsonResponse
    {
        $data = $request->validated();
        $customer = $request->user();

        /** @var Part $part */
        $part = Part::query()->findOrFail($data['part_id']);

        if (! $part->isPurchasable()) {
            throw DomainException::make(__('messages.cart.not_purchasable', ['item' => $part->title]));
        }

        $existing = $customer->cartItems()->where('part_id', $part->id)->first();
        $desiredQuantity = ($existing?->quantity ?? 0) + (int) $data['quantity'];

        if ($desiredQuantity > $part->stock) {
            throw DomainException::make(
                __('messages.cart.insufficient_stock', ['item' => $part->title, 'stock' => $part->stock]),
                ['quantity' => [__('messages.cart.insufficient_stock', ['item' => $part->title, 'stock' => $part->stock])]],
            );
        }

        $item = $customer->cartItems()->updateOrCreate(
            ['part_id' => $part->id],
            ['quantity' => $desiredQuantity],
        );

        $item->load(['part.category', 'part.images', 'part.merchant.merchantProfile']);

        return response()->json(['data' => $this->lineToArray($item)], 201);
    }

    /**
     * PATCH /cart/{item} — set the quantity of an existing line. Ownership is
     * enforced by the FormRequest; stock is re-checked here.
     *
     * @throws DomainException
     */
    public function update(UpdateCartItemRequest $request, CartItem $item): JsonResponse
    {
        $quantity = (int) $request->validated('quantity');

        $part = $item->part;
        if ($part === null || ! $part->isPurchasable()) {
            throw DomainException::make(__('messages.cart.not_purchasable', ['item' => $part?->title ?? '']));
        }

        if ($quantity > $part->stock) {
            throw DomainException::make(
                __('messages.cart.insufficient_stock', ['item' => $part->title, 'stock' => $part->stock]),
                ['quantity' => [__('messages.cart.insufficient_stock', ['item' => $part->title, 'stock' => $part->stock])]],
            );
        }

        $item->update(['quantity' => $quantity]);
        $item->load(['part.category', 'part.images', 'part.merchant.merchantProfile']);

        return response()->json(['data' => $this->lineToArray($item)]);
    }

    /**
     * DELETE /cart/{item} — remove a line. Scoped to the authenticated customer.
     */
    public function destroy(Request $request, CartItem $item): JsonResponse
    {
        abort_unless($item->customer_id === $request->user()->id, 403);

        $item->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    /**
     * Shape a single cart line with its part and computed line total.
     *
     * @return array<string, mixed>
     */
    private function lineToArray(CartItem $item): array
    {
        return [
            'id' => $item->id,
            'part_id' => $item->part_id,
            'quantity' => (int) $item->quantity,
            'line_total' => number_format($item->lineTotal(), 2, '.', ''),
            'part' => $item->part ? new PartResource($item->part) : null,
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, CartItem>  $items
     */
    private function subtotal($items): float
    {
        return round($items->reduce(
            fn (float $carry, CartItem $item) => $carry + $item->lineTotal(),
            0.0,
        ), 2);
    }
}
