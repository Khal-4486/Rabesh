<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Platform analytics API (FR-17.4). Read-only aggregate counts for orders,
 * users, listings, revenue, and pending work queues, sourced from
 * AnalyticsService::platformStats().
 */
class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsService $analytics,
    ) {
    }

    /**
     * Platform-wide statistics for the administrator dashboard (FR-17.4).
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->analytics->platformStats(),
        ]);
    }
}
