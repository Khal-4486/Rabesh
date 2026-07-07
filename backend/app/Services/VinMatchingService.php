<?php

namespace App\Services;

use App\Enums\PartStatus;
use App\Models\Part;
use App\Models\Vehicle;
use App\Models\VinEntry;
use Illuminate\Support\Collection;

/**
 * Smart VIN matching (SRS §2.8.3 / UC-03, FR-3.*). Prototype implementation
 * backed by the manually-seeded `vin_matrix` decode table:
 *
 *   validateVin()  — structural 17-char VIN check (no I/O/Q).
 *   decode()       — resolve a VIN to a Vehicle via vin_matrix.
 *   matchParts()   — active parts compatible with a vehicle, ranked by
 *                    merchant avg_rating then newest.
 */
class VinMatchingService
{
    /**
     * A valid VIN is exactly 17 characters, alphanumeric, and never contains
     * the letters I, O, or Q (ISO 3779 excludes them to avoid ambiguity).
     */
    public function validateVin(string $vin): bool
    {
        $vin = strtoupper(trim($vin));

        return (bool) preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin);
    }

    /**
     * Decode a VIN to its Vehicle using the localized vin_matrix table.
     * Returns null on an invalid VIN or when no seeded entry matches
     * (the "no match" case is handled cleanly by callers).
     */
    public function decode(string $vin): ?Vehicle
    {
        $vin = strtoupper(trim($vin));

        if (! $this->validateVin($vin)) {
            return null;
        }

        $entry = VinEntry::query()
            ->with(['vehicle.make', 'vehicle.model'])
            ->where('vin', $vin)
            ->first();

        return $entry?->vehicle;
    }

    /**
     * Return active parts compatible with the given vehicle (via
     * part_compatibilities), ranked by the owning merchant's avg_rating
     * (desc) then newest listing first. Returns an empty collection when
     * nothing matches.
     *
     * @return Collection<int, Part>
     */
    public function matchParts(Vehicle $vehicle): Collection
    {
        return Part::query()
            ->select('parts.*')
            ->where('parts.status', PartStatus::Active->value)
            ->where('parts.stock', '>', 0)
            ->whereHas('compatibleVehicles', fn ($q) => $q->where('vehicles.id', $vehicle->id))
            ->leftJoin('merchant_profiles', 'merchant_profiles.user_id', '=', 'parts.merchant_id')
            ->with([
                'category',
                'images',
                'compatibleVehicles.make',
                'compatibleVehicles.model',
                'merchant.merchantProfile',
            ])
            ->orderByDesc('merchant_profiles.avg_rating')
            ->orderByDesc('parts.created_at')
            ->get();
    }

    /**
     * Convenience: decode + match in one call.
     *
     * @return array{vehicle: Vehicle|null, parts: Collection<int, Part>}
     */
    public function resolve(string $vin): array
    {
        $vehicle = $this->decode($vin);

        return [
            'vehicle' => $vehicle,
            'parts' => $vehicle ? $this->matchParts($vehicle) : collect(),
        ];
    }
}
