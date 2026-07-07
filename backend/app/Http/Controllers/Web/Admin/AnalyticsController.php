<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Part;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Platform analytics (FR-17.4) — orders, users, listings and revenue trends.
 */
class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $totals = [
            'users' => User::count(),
            'orders' => Order::count(),
            'listings' => Part::count(),
            'revenue' => Order::where('status', OrderStatus::Completed->value)->sum('total'),
        ];

        $usersByRole = [];
        foreach (Role::cases() as $role) {
            $usersByRole[$role->value] = User::where('role', $role->value)->count();
        }

        $usersByStatus = [];
        foreach (UserStatus::cases() as $status) {
            $usersByStatus[$status->value] = User::where('status', $status->value)->count();
        }

        $ordersByStatus = [];
        foreach (OrderStatus::cases() as $status) {
            $ordersByStatus[$status->value] = Order::where('status', $status->value)->count();
        }

        $listingsByStatus = [];
        foreach (PartStatus::cases() as $status) {
            $listingsByStatus[$status->value] = Part::where('status', $status->value)->count();
        }

        // Last 6 months of order volume + revenue (completed orders).
        $trend = $this->monthlyTrend();

        // Top merchants by completed revenue.
        $topMerchants = Order::query()
            ->where('status', OrderStatus::Completed->value)
            ->selectRaw('merchant_id, COUNT(*) as orders, SUM(total) as revenue')
            ->groupBy('merchant_id')
            ->orderByDesc('revenue')
            ->limit(8)
            ->with('merchant:id,name')
            ->get();

        return view('admin.analytics.index', compact(
            'totals', 'usersByRole', 'usersByStatus', 'ordersByStatus',
            'listingsByStatus', 'trend', 'topMerchants'
        ));
    }

    /** @return array<int, array{label: string, orders: int, revenue: float}> */
    private function monthlyTrend(): array
    {
        $rows = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = Carbon::now()->startOfMonth()->subMonths($i);
            $end = (clone $start)->endOfMonth();

            $orders = Order::whereBetween('placed_at', [$start, $end])->count();
            $revenue = (float) Order::where('status', OrderStatus::Completed->value)
                ->whereBetween('placed_at', [$start, $end])
                ->sum('total');

            $rows[] = [
                'label' => $start->format('M Y'),
                'orders' => $orders,
                'revenue' => $revenue,
            ];
        }

        return $rows;
    }
}
