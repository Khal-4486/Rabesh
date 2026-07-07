<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Enums\PartCondition;
use App\Enums\PartStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Part;
use App\Models\PartImage;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Merchant inventory management (UC-12 / FR-12.*).
 *
 * New/edited listings enter the "pending" moderation queue; ≥1 photo is required
 * on creation (FR-12.3). Merchants may also flip a listing to sold / out_of_stock
 * (FR-12.5).
 */
class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $sortable = ['title', 'price', 'stock', 'status', 'created_at'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $query = Part::where('merchant_id', $request->user()->id)
            ->with(['category', 'primaryImage']);

        if ($status = $request->query('status')) {
            if (in_array($status, array_column(PartStatus::cases(), 'value'), true)) {
                $query->where('status', $status);
            }
        }

        if ($term = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('oem_number', 'like', "%{$term}%")
                    ->orWhere('brand', 'like', "%{$term}%");
            });
        }

        $parts = $query->orderBy($sort, $dir)
            ->paginate(12)
            ->withQueryString();

        $statuses = PartStatus::cases();

        return view('merchant.inventory.index', compact('parts', 'sort', 'dir', 'statuses'));
    }

    public function create(): View
    {
        return view('merchant.inventory.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePart($request, creating: true);

        $part = DB::transaction(function () use ($request, $data) {
            $part = new Part();
            $part->merchant_id = $request->user()->id;
            $part->fill($this->mapAttributes($data));
            $part->slug = $this->uniqueSlug($data['title']);
            $part->currency = 'LYD';
            $part->status = PartStatus::Pending; // new listings await moderation (FR-12.4)
            $part->views_count = 0;
            $part->save();

            $this->syncCompatibilities($part, $data['vehicle_ids'] ?? []);
            $this->storeImages($part, $request->file('images', []), makeFirstPrimary: true);

            return $part;
        });

        return redirect()
            ->route('merchant.inventory.edit', $part)
            ->with('success', __('Listing ":title" created and submitted for review.', ['title' => $part->title]));
    }

    public function edit(Request $request, Part $part): View
    {
        $this->authorizeOwner($request, $part);

        $part->load(['images', 'compatibleVehicles']);

        return view('merchant.inventory.edit', array_merge($this->formData(), [
            'part' => $part,
            'selectedVehicleIds' => $part->compatibleVehicles->pluck('id')->all(),
        ]));
    }

    public function update(Request $request, Part $part): RedirectResponse
    {
        $this->authorizeOwner($request, $part);

        $data = $this->validatePart($request, creating: false);

        DB::transaction(function () use ($request, $part, $data) {
            $part->fill($this->mapAttributes($data));

            // Content edits re-enter moderation unless the listing was retired.
            if (in_array($part->status, [PartStatus::Active, PartStatus::Rejected], true)) {
                $part->status = PartStatus::Pending;
                $part->approved_at = null;
                $part->rejected_reason = null;
            }

            $part->save();

            $this->syncCompatibilities($part, $data['vehicle_ids'] ?? []);
            $this->storeImages($part, $request->file('images', []), makeFirstPrimary: false);
        });

        return redirect()
            ->route('merchant.inventory.edit', $part)
            ->with('success', __('Listing updated.'));
    }

    public function destroy(Request $request, Part $part): RedirectResponse
    {
        $this->authorizeOwner($request, $part);

        DB::transaction(function () use ($part) {
            foreach ($part->images as $image) {
                Storage::disk('public')->delete($image->path);
            }
            $part->images()->delete();
            $part->compatibleVehicles()->detach();
            $part->delete();
        });

        return redirect()
            ->route('merchant.inventory.index')
            ->with('success', __('Listing deleted.'));
    }

    /** Delete a single image (keeps ≥1 image invariant for active listings). */
    public function destroyImage(Request $request, Part $part, PartImage $image): RedirectResponse
    {
        $this->authorizeOwner($request, $part);

        if ($image->part_id !== $part->id) {
            abort(404);
        }

        if ($part->images()->count() <= 1) {
            return back()->with('error', __('A listing must keep at least one photo.'));
        }

        DB::transaction(function () use ($part, $image) {
            $wasPrimary = $image->is_primary;
            Storage::disk('public')->delete($image->path);
            $image->delete();

            if ($wasPrimary && ($next = $part->images()->first())) {
                $next->update(['is_primary' => true]);
            }
        });

        return back()->with('success', __('Photo removed.'));
    }

    /** Promote an image to the primary (cover) photo. */
    public function makePrimary(Request $request, Part $part, PartImage $image): RedirectResponse
    {
        $this->authorizeOwner($request, $part);

        if ($image->part_id !== $part->id) {
            abort(404);
        }

        DB::transaction(function () use ($part, $image) {
            $part->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return back()->with('success', __('Cover photo updated.'));
    }

    /** FR-12.5 — mark a listing sold or out_of_stock (or reactivate). */
    public function stock(Request $request, Part $part): RedirectResponse
    {
        $this->authorizeOwner($request, $part);

        $data = $request->validate([
            'status' => ['required', Rule::in([
                PartStatus::Sold->value,
                PartStatus::OutOfStock->value,
                PartStatus::Active->value,
            ])],
        ]);

        $target = PartStatus::from($data['status']);

        // Reactivating a retired listing sends it back through moderation.
        if ($target === PartStatus::Active) {
            $part->status = PartStatus::Pending;
            $part->approved_at = null;
            if ($part->stock < 1) {
                $part->stock = 1;
            }
            $message = __('Listing resubmitted for review.');
        } else {
            $part->status = $target;
            if ($target === PartStatus::Sold) {
                $part->stock = 0;
            }
            $message = __('Listing marked as :status.', ['status' => $target->label()]);
        }

        $part->save();

        return back()->with('success', $message);
    }

    // ---------------------------------------------------------------------

    private function authorizeOwner(Request $request, Part $part): void
    {
        abort_unless($part->merchant_id === $request->user()->id, 403);
    }

    /** @return array<string, mixed> */
    private function validatePart(Request $request, bool $creating): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:180'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:5000'],
            'condition' => ['required', Rule::in(PartCondition::values())],
            'oem_number' => ['nullable', 'string', 'max:80'],
            'brand' => ['nullable', 'string', 'max:80'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'city' => ['required', 'string', 'max:80'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'vehicle_ids' => ['nullable', 'array'],
            'vehicle_ids.*' => ['integer', 'exists:vehicles,id'],
            'images' => [$creating ? 'required' : 'nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        if ($creating) {
            // FR-12.3 — at least one photo on creation.
            $rules['images'][] = 'min:1';
        }

        return $request->validate($rules);
    }

    /** @return array<string, mixed> */
    private function mapAttributes(array $data): array
    {
        return [
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'description' => $data['description'],
            'condition' => $data['condition'],
            'oem_number' => $data['oem_number'] ?? null,
            'brand' => $data['brand'] ?? null,
            'price' => $data['price'],
            'stock' => $data['stock'],
            'city' => $data['city'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ];
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'part';
        $slug = $base;
        $i = 1;
        while (Part::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug.'-'.Str::lower(Str::random(4));
    }

    private function syncCompatibilities(Part $part, array $vehicleIds): void
    {
        $part->compatibleVehicles()->sync(array_values(array_unique(array_map('intval', $vehicleIds))));
    }

    /**
     * Persist uploaded images to the public disk and rows in part_images.
     *
     * @param  \Illuminate\Http\UploadedFile[]  $files
     */
    private function storeImages(Part $part, array $files, bool $makeFirstPrimary): void
    {
        $files = array_filter($files);
        if (empty($files)) {
            return;
        }

        $hasPrimary = $part->images()->where('is_primary', true)->exists();
        $first = true;

        foreach ($files as $file) {
            $path = $file->store("parts/{$part->id}", 'public');

            $isPrimary = false;
            if (! $hasPrimary && $makeFirstPrimary && $first) {
                $isPrimary = true;
                $hasPrimary = true;
            }

            $part->images()->create([
                'path' => $path,
                'is_primary' => $isPrimary,
            ]);

            $first = false;
        }

        // Guarantee exactly one primary image exists.
        if (! $part->images()->where('is_primary', true)->exists() && ($any = $part->images()->first())) {
            $any->update(['is_primary' => true]);
        }
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'categories' => Category::orderBy('name')->get(),
            'conditions' => PartCondition::cases(),
            'vehicles' => Vehicle::with(['make', 'model'])
                ->orderBy('make_id')
                ->orderBy('model_id')
                ->orderByDesc('year')
                ->get(),
        ];
    }
}
