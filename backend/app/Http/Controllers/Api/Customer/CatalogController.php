<?php

namespace App\Http\Controllers\Api\Customer;

use App\Enums\PartCondition;
use App\Enums\PartStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PartResource;
use App\Models\Part;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer-facing catalog (UC-04/05, FR-4.*, FR-5.*). Browsing, filtering and
 * sorting of active listings, full detail with a view-count increment, and the
 * favorites (wishlist) sub-resource. Only status=active parts are ever exposed.
 */
class CatalogController extends Controller
{
    /**
     * GET /parts — browse/filter/sort active listings (FR-4.*).
     *
     * Filters: make_id, model_id, category_id, condition, brand, min_price,
     * max_price, city, q. Sort: price_asc|price_desc|rating|newest (default).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));
        $customerId = $request->user()?->id;

        $query = Part::query()
            ->where('parts.status', PartStatus::Active->value)
            ->with([
                'category',
                'images',
                'merchant.merchantProfile',
            ]);

        $this->applyFilters($query, $request);
        $this->applySort($query, $request);

        // Flag favorites for the current customer without an N+1.
        if ($customerId !== null) {
            $query->withExists(['favorites as is_favorite' => fn ($q) => $q->where('customer_id', $customerId)]);
        }

        $parts = $query->paginate($perPage)->withQueryString();

        return PartResource::collection($parts)->response();
    }

    /**
     * GET /parts/{part} — full detail (FR-5.*). Increments views_count and
     * eager-loads images, compatible vehicles, and merchant rating. 404 for any
     * listing that is not active.
     */
    public function show(Request $request, Part $part): JsonResponse
    {
        abort_unless($part->status === PartStatus::Active, 404);

        // Atomic view increment so concurrent reads don't clobber the counter.
        $part->increment('views_count');

        $part->load([
            'category',
            'images',
            'compatibleVehicles.make',
            'compatibleVehicles.model',
            'merchant.merchantProfile',
        ]);

        $customerId = $request->user()?->id;
        if ($customerId !== null) {
            $part->setAttribute(
                'is_favorite',
                $part->favorites()->where('customer_id', $customerId)->exists(),
            );
        }

        return response()->json(['data' => new PartResource($part)]);
    }

    /**
     * POST /parts/{part}/favorite — add to wishlist (idempotent).
     */
    public function favorite(Request $request, Part $part): JsonResponse
    {
        $customer = $request->user();

        $customer->favorites()->firstOrCreate(['part_id' => $part->id]);

        return response()->json([
            'data' => ['part_id' => $part->id, 'is_favorite' => true],
        ], 201);
    }

    /**
     * DELETE /parts/{part}/favorite — remove from wishlist (idempotent).
     */
    public function unfavorite(Request $request, Part $part): JsonResponse
    {
        $request->user()->favorites()->where('part_id', $part->id)->delete();

        return response()->json([
            'data' => ['part_id' => $part->id, 'is_favorite' => false],
        ]);
    }

    /**
     * GET /favorites — the customer's saved active listings (FR-4.*).
     */
    public function favorites(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        $parts = Part::query()
            ->where('parts.status', PartStatus::Active->value)
            ->whereHas('favorites', fn ($q) => $q->where('customer_id', $request->user()->id))
            ->with(['category', 'images', 'merchant.merchantProfile'])
            ->withExists(['favorites as is_favorite' => fn ($q) => $q->where('customer_id', $request->user()->id)])
            ->latest('parts.created_at')
            ->paginate($perPage)
            ->withQueryString();

        return PartResource::collection($parts)->response();
    }

    /**
     * Apply the documented catalog filters to the query builder (FR-4.*).
     */
    private function applyFilters(Builder $query, Request $request): void
    {
        if ($request->filled('make_id')) {
            $makeId = (int) $request->integer('make_id');
            $query->whereHas('compatibleVehicles', fn ($q) => $q->where('vehicles.make_id', $makeId));
        }

        if ($request->filled('model_id')) {
            $modelId = (int) $request->integer('model_id');
            $query->whereHas('compatibleVehicles', fn ($q) => $q->where('vehicles.model_id', $modelId));
        }

        if ($request->filled('category_id')) {
            $query->where('parts.category_id', (int) $request->integer('category_id'));
        }

        if ($request->filled('condition')) {
            $condition = PartCondition::tryFrom((string) $request->string('condition'));
            if ($condition !== null) {
                $query->where('parts.condition', $condition->value);
            }
        }

        if ($request->filled('brand')) {
            $query->where('parts.brand', (string) $request->string('brand'));
        }

        if ($request->filled('min_price')) {
            $query->where('parts.price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('parts.price', '<=', (float) $request->input('max_price'));
        }

        if ($request->filled('city')) {
            $query->where('parts.city', (string) $request->string('city'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->string('q'));
            if ($term !== '') {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $query->where(function (Builder $q) use ($like): void {
                    $q->where('parts.title', 'like', $like)
                        ->orWhere('parts.description', 'like', $like)
                        ->orWhere('parts.oem_number', 'like', $like)
                        ->orWhere('parts.brand', 'like', $like);
                });
            }
        }
    }

    /**
     * Apply the requested sort, defaulting to newest first (FR-4.*).
     */
    private function applySort(Builder $query, Request $request): void
    {
        switch ((string) $request->string('sort')) {
            case 'price_asc':
                $query->orderBy('parts.price');
                break;
            case 'price_desc':
                $query->orderByDesc('parts.price');
                break;
            case 'rating':
                $query->leftJoin('merchant_profiles', 'merchant_profiles.user_id', '=', 'parts.merchant_id')
                    ->select('parts.*')
                    ->orderByDesc('merchant_profiles.avg_rating')
                    ->orderByDesc('parts.created_at');
                break;
            case 'newest':
            default:
                $query->orderByDesc('parts.created_at');
                break;
        }
    }
}
