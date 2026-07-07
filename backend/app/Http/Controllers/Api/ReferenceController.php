<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\VehicleResource;
use App\Models\Category;
use App\Models\VehicleMake;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Reference / lookup data (API_CONTRACT.md "Reference data"): the category
 * tree, vehicle makes, and models per make. Auth-required, read-only.
 */
class ReferenceController extends Controller
{
    /**
     * Category tree (root categories with nested children).
     */
    public function categories(): JsonResponse
    {
        $roots = Category::query()
            ->whereNull('parent_id')
            ->with('children.children')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => CategoryResource::collection($roots)]);
    }

    /**
     * All vehicle makes.
     */
    public function makes(): JsonResponse
    {
        $makes = VehicleMake::query()
            ->orderBy('name')
            ->get(['id', 'name', 'country']);

        return response()->json([
            'data' => $makes->map(fn (VehicleMake $make) => [
                'id' => $make->id,
                'name' => $make->name,
                'country' => $make->country,
            ])->all(),
        ]);
    }

    /**
     * Models belonging to a make, plus the distinct decoded vehicles
     * (year/engine variants) so the client can build compatibility filters.
     */
    public function modelsForMake(VehicleMake $make): JsonResponse
    {
        $models = $make->models()->orderBy('name')->get(['id', 'name', 'make_id']);

        $vehicles = Vehicle::query()
            ->where('make_id', $make->id)
            ->with(['make', 'model'])
            ->orderBy('model_id')
            ->orderByDesc('year')
            ->get();

        return response()->json([
            'data' => [
                'make' => ['id' => $make->id, 'name' => $make->name, 'country' => $make->country],
                'models' => $models->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'make_id' => $m->make_id,
                ])->all(),
                'vehicles' => VehicleResource::collection($vehicles),
            ],
        ]);
    }
}
