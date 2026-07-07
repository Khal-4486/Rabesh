<?php

namespace App\Http\Controllers\Api\Merchant;

use App\Enums\PartStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\AddPartImagesRequest;
use App\Http\Requests\Merchant\SetStockRequest;
use App\Http\Requests\Merchant\StorePartRequest;
use App\Http\Requests\Merchant\UpdatePartRequest;
use App\Http\Resources\PartResource;
use App\Models\Part;
use App\Models\PartImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Merchant inventory management (UC-12, FR-12.*). A merchant only ever sees or
 * mutates their own listings — every query is scoped to the authenticated
 * merchant and every write FormRequest re-checks ownership. New listings land
 * as `pending` for administrator moderation and require at least one photo.
 */
class InventoryController extends Controller
{
    /**
     * Paginated list of THIS merchant's listings, newest first. Optional
     * `?status=` filter (pending|active|rejected|sold|out_of_stock).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        $query = $request->user()
            ->parts()
            ->with(['category', 'images', 'compatibleVehicles.make', 'compatibleVehicles.model'])
            ->withCount('favorites')
            ->latest();

        if ($request->filled('status')) {
            $status = (string) $request->string('status');
            if (in_array($status, array_map(fn ($s) => $s->value, PartStatus::cases()), true)) {
                $query->where('status', $status);
            }
        }

        $parts = $query->paginate($perPage);

        return PartResource::collection($parts)->response();
    }

    /**
     * Create a listing (FR-12.1/12.2/12.3). Stores uploaded photos on the
     * `public` disk as PartImage rows (first is primary), syncs vehicle
     * compatibility, and sets status = pending for moderation.
     */
    public function store(StorePartRequest $request): JsonResponse
    {
        $data = $request->validated();
        $merchant = $request->user();

        /** @var array<int, UploadedFile> $images */
        $images = $request->file('images', []);

        $part = DB::transaction(function () use ($data, $merchant, $images) {
            /** @var Part $part */
            $part = Part::create([
                'merchant_id' => $merchant->id,
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'slug' => $this->uniqueSlug($data['title']),
                'description' => $data['description'],
                'condition' => $data['condition'],
                'oem_number' => $data['oem_number'] ?? null,
                'brand' => $data['brand'] ?? null,
                'price' => $data['price'],
                'currency' => $data['currency'] ?? 'LYD',
                'stock' => $data['stock'],
                'status' => PartStatus::Pending,
                'city' => $data['city'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ]);

            $this->storeImages($part, $images, markFirstPrimary: true);

            if (! empty($data['vehicle_ids'])) {
                $part->compatibleVehicles()->sync($data['vehicle_ids']);
            }

            return $part;
        });

        return response()->json(['data' => new PartResource($this->loadPart($part))], 201);
    }

    /**
     * Full detail of one of the merchant's own listings.
     */
    public function show(Request $request, Part $part): JsonResponse
    {
        $this->authorizeOwnership($request, $part);

        return response()->json(['data' => new PartResource($this->loadPart($part))]);
    }

    /**
     * Update a listing (FR-12.4). Any edit sends the listing back to `pending`
     * for re-moderation. Vehicle compatibility is synced when provided.
     */
    public function update(UpdatePartRequest $request, Part $part): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $part) {
            $attributes = collect($data)->except('vehicle_ids')->all();

            if (array_key_exists('title', $attributes)) {
                $attributes['slug'] = $this->uniqueSlug($attributes['title'], $part->id);
            }

            // A material edit re-enters moderation unless the listing was
            // already sold/out_of_stock (a pure availability state).
            if (! empty($attributes) && ! in_array($part->status, [PartStatus::Sold, PartStatus::OutOfStock], true)) {
                $attributes['status'] = PartStatus::Pending;
                $attributes['approved_at'] = null;
            }

            if (! empty($attributes)) {
                $part->update($attributes);
            }

            if (array_key_exists('vehicle_ids', $data)) {
                $part->compatibleVehicles()->sync($data['vehicle_ids']);
            }
        });

        return response()->json(['data' => new PartResource($this->loadPart($part->refresh()))]);
    }

    /**
     * Delete a listing along with its stored photos.
     */
    public function destroy(Request $request, Part $part): JsonResponse
    {
        $this->authorizeOwnership($request, $part);

        DB::transaction(function () use ($part) {
            foreach ($part->images as $image) {
                if ($image->path) {
                    Storage::disk('public')->delete($image->path);
                }
            }

            $part->compatibleVehicles()->detach();
            $part->images()->delete();
            $part->delete();
        });

        return response()->json(['data' => ['message' => 'Listing deleted.']]);
    }

    /**
     * Append one or more photos to an existing listing (FR-12.3).
     */
    public function addImages(AddPartImagesRequest $request, Part $part): JsonResponse
    {
        /** @var array<int, UploadedFile> $images */
        $images = $request->file('images', []);

        DB::transaction(function () use ($part, $images) {
            $hasPrimary = $part->images()->where('is_primary', true)->exists();
            $this->storeImages($part, $images, markFirstPrimary: ! $hasPrimary);
        });

        return response()->json(['data' => new PartResource($this->loadPart($part->refresh()))]);
    }

    /**
     * Delete one photo from a listing. Promotes another image to primary if the
     * deleted one was primary, and never removes the last remaining photo
     * (≥1 required, FR-12.3).
     */
    public function deleteImage(Request $request, Part $part, PartImage $image): JsonResponse
    {
        $this->authorizeOwnership($request, $part);

        if ($image->part_id !== $part->id) {
            return response()->json(['message' => 'Image not found for this listing.'], 404);
        }

        if ($part->images()->count() <= 1) {
            return response()->json([
                'message' => 'A listing must keep at least one photo.',
                'errors' => ['images' => ['A listing must keep at least one photo.']],
            ], 422);
        }

        DB::transaction(function () use ($part, $image) {
            $wasPrimary = (bool) $image->is_primary;

            if ($image->path) {
                Storage::disk('public')->delete($image->path);
            }
            $image->delete();

            if ($wasPrimary) {
                $next = $part->images()->orderBy('id')->first();
                $next?->update(['is_primary' => true]);
            }
        });

        return response()->json(['data' => new PartResource($this->loadPart($part->refresh()))]);
    }

    /**
     * Mark a listing sold / out_of_stock / active (FR-12.5). Setting sold or
     * out_of_stock zeroes stock; reactivating requires positive stock.
     */
    public function setStock(SetStockRequest $request, Part $part): JsonResponse
    {
        $data = $request->validated();
        $status = PartStatus::from($data['status']);

        $attributes = ['status' => $status];

        if ($status === PartStatus::Sold || $status === PartStatus::OutOfStock) {
            $attributes['stock'] = 0;
        } elseif ($status === PartStatus::Active) {
            $attributes['stock'] = isset($data['stock']) ? (int) $data['stock'] : max(1, (int) $part->stock);
        }

        $part->update($attributes);

        return response()->json(['data' => new PartResource($this->loadPart($part->refresh()))]);
    }

    /**
     * Persist uploaded images to the `public` disk and create PartImage rows.
     *
     * @param  array<int, UploadedFile>  $images
     */
    protected function storeImages(Part $part, array $images, bool $markFirstPrimary): void
    {
        $index = 0;
        foreach ($images as $image) {
            if (! $image instanceof UploadedFile) {
                continue;
            }

            $path = $image->store('parts/'.$part->id, 'public');

            PartImage::create([
                'part_id' => $part->id,
                'path' => $path,
                'is_primary' => $markFirstPrimary && $index === 0,
            ]);

            $index++;
        }
    }

    /**
     * Eager-load the relations the PartResource renders.
     */
    protected function loadPart(Part $part): Part
    {
        return $part->load([
            'category',
            'images',
            'compatibleVehicles.make',
            'compatibleVehicles.model',
            'merchant.merchantProfile',
        ]);
    }

    /**
     * Guard read-only routes that use plain route-model binding (no FormRequest).
     */
    protected function authorizeOwnership(Request $request, Part $part): void
    {
        abort_unless($part->merchant_id === $request->user()->id, 403, 'This listing does not belong to you.');
    }

    /**
     * Build a URL-safe, unique slug from the title (ignoring a given part id
     * when re-slugging on update).
     */
    protected function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'part';
        $slug = $base;
        $suffix = 1;

        while (
            Part::where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
