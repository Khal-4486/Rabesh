<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Part;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administrator dashboard — platform analytics cards + moderation queue
 * counts (FR-16 and FR-17.4).
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $stats = [
            'total_users' => User::count(),
            'merchants' => User::where('role', Role::Merchant->value)->count(),
            'customers' => User::where('role', Role::Customer->value)->count(),
            'drivers' => User::where('role', Role::Driver->value)->count(),
            'active_listings' => Part::where('status', PartStatus::Active->value)->count(),
            'total_orders' => Order::count(),
        ];

        // Actionable queues that need administrator attention.
        $queues = [
            'pending_users' => User::where('status', UserStatus::Pending->value)->count(),
            'pending_listings' => Part::where('status', PartStatus::Pending->value)->count(),
            'open_disputes' => ReturnRequest::where('status', ReturnStatus::UnderReview->value)->count(),
            'pending_reviews' => Review::where('status', ReviewStatus::Pending->value)->count(),
            'flagged_chats' => Conversation::where('is_flagged', true)->count(),
        ];

        $revenue = Order::where('status', OrderStatus::Completed->value)->sum('total');

        $ordersByStatus = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentUsers = User::latest()->limit(6)->get();
        $recentOrders = Order::with(['customer', 'merchant'])->latest('placed_at')->limit(6)->get();

        return view('admin.dashboard', compact(
            'stats', 'queues', 'revenue', 'ordersByStatus', 'recentUsers', 'recentOrders'
        ));
    }
}
