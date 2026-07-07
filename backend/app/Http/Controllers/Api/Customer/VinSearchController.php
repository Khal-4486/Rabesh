<?php

namespace App\Http\Controllers\Api\Customer;

use App\Enums\PartCondition;
use App\Http\Controllers\Controller;
use App\Http\Resources\PartResource;
use App\Http\Resources\VehicleResource;
use App\Services\VinMatchingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Smart VIN search (UC-03, FR-3.*). Validates and decodes a 17-character VIN
 * via VinMatchingService, then returns the decoded vehicle plus the ranked
 * compatible active parts. When the VIN is invalid, undecodable, or yields no
 * matching parts, a helpful "post a part request" payload is returned so the
 * client can steer the customer into the reverse-auction flow (FR-7.*).
 */
class VinSearchController extends Controller
{
    public function __construct(
        private readonly VinMatchingService $vinMatching,
    ) {
    }

    /**
     * GET /vin/{vin}
     *
     * Optional filters narrow the ranked matches without changing the decode:
     *   category_id, condition (new|used|refurbished), min_price, max_price.
     */
    public function show(Request $request, string $vin): JsonResponse
    {
        $vin = strtoupper(trim($vin));

        if (! $this->vinMatching->validateVin($vin)) {
            return response()->json([
                'data' => $this->noMatchPayload($vin, 'invalid_vin', null, collect()),
            ], 422);
        }

        $vehicle = $this->vinMatching->decode($vin);

        if ($vehicle === null) {
            return response()->json([
                'data' => $this->noMatchPayload($vin, 'no_vehicle', null, collect()),
            ]);
        }

        $parts = $this->applyFilters($request, $this->vinMatching->matchParts($vehicle));

        if ($parts->isEmpty()) {
            return response()->json([
                'data' => $this->noMatchPayload($vin, 'no_parts', $vehicle, collect()),
            ]);
        }

        return response()->json([
            'data' => [
                'vin' => $vin,
                'matched' => true,
                'vehicle' => new VehicleResource($vehicle->loadMissing(['make', 'model'])),
                'parts_count' => $parts->count(),
                'parts' => PartResource::collection($parts),
            ],
        ]);
    }

    /**
     * Apply the optional customer filters to the ranked match collection,
     * preserving the service's ranking order (rating desc, then newest).
     *
     * @param  Collection<int, \App\Models\Part>  $parts
     * @return Collection<int, \App\Models\Part>
     */
    private function applyFilters(Request $request, Collection $parts): Collection
    {
        if ($request->filled('category_id')) {
            $categoryId = (int) $request->integer('category_id');
            $parts = $parts->where('category_id', $categoryId);
        }

        if ($request->filled('condition')) {
            $condition = PartCondition::tryFrom((string) $request->string('condition'));
            if ($condition !== null) {
                $parts = $parts->filter(fn ($part) => $part->condition === $condition);
            }
        }

        if ($request->filled('min_price')) {
            $min = (float) $request->input('min_price');
            $parts = $parts->filter(fn ($part) => (float) $part->price >= $min);
        }

        if ($request->filled('max_price')) {
            $max = (float) $request->input('max_price');
            $parts = $parts->filter(fn ($part) => (float) $part->price <= $max);
        }

        return $parts->values();
    }

    /**
     * Build the "no match — post a part request" payload (FR-3.4/7.1). Carries
     * the decoded vehicle when known so the client can pre-fill the request.
     *
     * @param  Collection<int, \App\Models\Part>  $parts
     * @return array<string, mixed>
     */
    private function noMatchPayload(string $vin, string $reason, ?object $vehicle, Collection $parts): array
    {
        return [
            'vin' => $vin,
            'matched' => false,
            'reason' => $reason,
            'vehicle' => $vehicle !== null
                ? new VehicleResource($vehicle->loadMissing(['make', 'model']))
                : null,
            'parts_count' => 0,
            'parts' => PartResource::collection($parts),
            'suggestion' => [
                'action' => 'post_part_request',
                'endpoint' => '/api/v1/part-requests',
                'message' => __('messages.vin.no_match'),
                'prefill' => [
                    'vin' => $vin,
                    'vehicle_id' => $vehicle?->id,
                ],
            ],
        ];
    }
}
