<?php

use App\Http\Controllers\Web\Admin\AnalyticsController;
use App\Http\Controllers\Web\Admin\ConsultationController;
use App\Http\Controllers\Web\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Web\Admin\DisputeController;
use App\Http\Controllers\Web\Admin\ModerationController;
use App\Http\Controllers\Web\Admin\UserController;
use App\Http\Controllers\Web\Auth\LoginController;
use App\Http\Controllers\Web\Merchant\DashboardController as MerchantDashboardController;
use App\Http\Controllers\Web\Merchant\InventoryController;
use App\Http\Controllers\Web\Merchant\OrderController;
use App\Http\Controllers\Web\Merchant\PartRequestController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rabesh — Blade Web Portal (Merchant + Administrator)
|--------------------------------------------------------------------------
| Server-rendered dashboards. Session guard 'web'. Customers and Drivers are
| served by the Flutter app and cannot sign in here (SRS §2.14.4).
*/

// Landing: route to the correct dashboard, or the login screen.
Route::get('/', function () {
    $user = Auth::guard('web')->user();

    if ($user && $user->isActive()) {
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->isMerchant()) {
            return redirect()->route('merchant.dashboard');
        }
    }

    return redirect('/login');
})->name('home');

/*
|--------------------------------------------------------------------------
| Guest authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Language toggle (Arabic RTL / English LTR). Persists in session + on the user.
Route::get('/locale/{locale}', function (string $locale) {
    $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';
    session(['locale' => $locale]);

    if ($user = Auth::guard('web')->user()) {
        $user->forceFill(['locale' => $locale])->saveQuietly();
    }

    return redirect()->back();
})->name('locale.switch');

/*
|--------------------------------------------------------------------------
| Merchant portal (role:merchant, active)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'portal:merchant'])
    ->prefix('merchant')
    ->name('merchant.')
    ->group(function () {
        Route::get('/', [MerchantDashboardController::class, 'index'])->name('dashboard');

        // Inventory (UC-12 / FR-12.*)
        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
        Route::post('inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::get('inventory/{part}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
        Route::put('inventory/{part}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::delete('inventory/{part}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
        Route::patch('inventory/{part}/stock', [InventoryController::class, 'stock'])->name('inventory.stock');
        Route::delete('inventory/{part}/images/{image}', [InventoryController::class, 'destroyImage'])
            ->name('inventory.images.destroy');
        Route::patch('inventory/{part}/images/{image}/primary', [InventoryController::class, 'makePrimary'])
            ->name('inventory.images.primary');

        // Part requests / reverse auction (UC-13 / FR-13.*)
        Route::get('requests', [PartRequestController::class, 'index'])->name('requests.index');
        Route::get('requests/{partRequest}', [PartRequestController::class, 'show'])->name('requests.show');
        Route::post('requests/{partRequest}/bids', [PartRequestController::class, 'bid'])->name('requests.bid');

        // Orders (UC-14 / FR-14.*)
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/accept', [OrderController::class, 'accept'])->name('orders.accept');
        Route::patch('orders/{order}/reject', [OrderController::class, 'reject'])->name('orders.reject');
        Route::patch('orders/{order}/ready', [OrderController::class, 'ready'])->name('orders.ready');
    });

/*
|--------------------------------------------------------------------------
| Administrator portal (role:admin, active)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'portal:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // User management (UC-16 / FR-16.1/16.2)
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::patch('users/{user}/reject', [UserController::class, 'reject'])->name('users.reject');
        Route::patch('users/{user}/ban', [UserController::class, 'ban'])->name('users.ban');

        // Moderation — listings (FR-16.3/16.4)
        Route::get('moderation/listings', [ModerationController::class, 'listings'])->name('moderation.listings');
        Route::get('moderation/listings/{part}', [ModerationController::class, 'showListing'])->name('moderation.listings.show');
        Route::patch('moderation/listings/{part}/approve', [ModerationController::class, 'approveListing'])->name('moderation.listings.approve');
        Route::patch('moderation/listings/{part}/reject', [ModerationController::class, 'rejectListing'])->name('moderation.listings.reject');

        // Moderation — reviews (FR-11.3)
        Route::get('moderation/reviews', [ModerationController::class, 'reviews'])->name('moderation.reviews');
        Route::patch('moderation/reviews/{review}/approve', [ModerationController::class, 'approveReview'])->name('moderation.reviews.approve');
        Route::patch('moderation/reviews/{review}/reject', [ModerationController::class, 'rejectReview'])->name('moderation.reviews.reject');

        // Disputes / returns (UC-17 / FR-17.1/17.2)
        Route::get('disputes', [DisputeController::class, 'index'])->name('disputes.index');
        Route::get('disputes/{dispute}', [DisputeController::class, 'show'])->name('disputes.show');
        Route::patch('disputes/{dispute}/approve', [DisputeController::class, 'approve'])->name('disputes.approve');
        Route::patch('disputes/{dispute}/reject', [DisputeController::class, 'reject'])->name('disputes.reject');

        // Consultation oversight (UC-18 / FR-18.*)
        Route::get('consultations', [ConsultationController::class, 'index'])->name('consultations.index');
        Route::get('consultations/{conversation}', [ConsultationController::class, 'show'])->name('consultations.show');
        Route::post('consultations/{conversation}/action', [ConsultationController::class, 'action'])->name('consultations.action');

        // Analytics (FR-17.4)
        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    });
