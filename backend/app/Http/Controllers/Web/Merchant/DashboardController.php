<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Http\Controllers\Controller;
use App\Models\Bid;
use App\Models\Order;
use App\Models\Part;
use App\Models\PartRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Merchant home dashboard — inventory & sales snapshot (UC-12/14).
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $merchantId = $request->user()->id;

        $stats = [
            'active_listings' => Part::where('merchant_id', $merchantId)
                ->where('status', PartStatus::Active->value)->count(),
            'pending_listings' => Part::where('merchant_id', $merchantId)
                ->where('status', PartStatus::Pending->value)->count(),
            'new_orders' => Order::where('merchant_id', $merchantId)
                ->where('status', OrderStatus::Pending->value)->count(),
            'active_orders' => Order::where('merchant_id', $merchantId)
                ->whereIn('status', [
                    OrderStatus::Accepted->value,
                    OrderStatus::ReadyForPickup->value,
                    OrderStatus::OutForDelivery->value,
                ])->count(),
            'completed_orders' => Order::where('merchant_id', $merchantId)
                ->where('status', OrderStatus::Completed->value)->count(),
            'open_bids' => Bid::where('merchant_id', $merchantId)
                ->where('status', 'submitted')->count(),
        ];

        // Lifetime revenue from completed orders (money kept as decimal, summed in SQL).
        $revenue = Order::where('merchant_id', $merchantId)
            ->where('status', OrderStatus::Completed->value)
            ->sum('total');

        $recentOrders = Order::where('merchant_id', $merchantId)
            ->with('customer')
            ->latest('placed_at')
            ->limit(6)
            ->get();

        $lowStock = Part::where('merchant_id', $merchantId)
            ->where('status', PartStatus::Active->value)
            ->where('stock', '<=', 2)
            ->orderBy('stock')
            ->limit(6)
            ->get();

        $openRequests = PartRequest::where('status', 'open')
            ->where('expires_at', '>', now())
            ->count();

        return view('merchant.dashboard', compact(
            'stats', 'revenue', 'recentOrders', 'lowStock', 'openRequests'
        ));
    }
}
