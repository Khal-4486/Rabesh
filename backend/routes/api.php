<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConsultationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReferenceController;
use App\Http\Controllers\Api\Customer\CartController;
use App\Http\Controllers\Api\Customer\CatalogController;
use App\Http\Controllers\Api\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Api\Customer\PartRequestController as CustomerPartRequestController;
use App\Http\Controllers\Api\Customer\VinSearchController;
use App\Http\Controllers\Api\Merchant\InventoryController;
use App\Http\Controllers\Api\Merchant\MerchantOrderController;
use App\Http\Controllers\Api\Merchant\MerchantPartRequestController;
use App\Http\Controllers\Api\Driver\DeliveryController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\Admin\AnalyticsController;
use App\Http\Controllers\Api\Admin\ConsultationSupervisionController;
use App\Http\Controllers\Api\Admin\DisputeController;
use App\Http\Controllers\Api\Admin\ModerationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (v1) — see docs/API_CONTRACT.md for the full specification.
| RBAC is enforced by the `role:` and `active` middleware (SRS §2.13).
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // ---- Public auth (UC-01, UC-02) --------------------------------------
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);

    Route::middleware('auth:sanctum')->group(function () {
        // ---- Session / account -------------------------------------------
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/fcm-token', [AuthController::class, 'fcmToken']);

        // ---- Reference data ----------------------------------------------
        Route::get('categories', [ReferenceController::class, 'categories']);
        Route::get('makes', [ReferenceController::class, 'makes']);
        Route::get('makes/{make}/models', [ReferenceController::class, 'modelsForMake']);

        // ---- Notifications ------------------------------------------------
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);

        // ---- Consultation chat (UC-08) — participants only ----------------
        Route::get('conversations', [ConsultationController::class, 'conversations']);
        Route::post('conversations', [ConsultationController::class, 'storeConversation']);
        Route::get('conversations/{conversation}/messages', [ConsultationController::class, 'messages']);
        Route::post('conversations/{conversation}/messages', [ConsultationController::class, 'sendMessage']);
        Route::post('conversations/{conversation}/read', [ConsultationController::class, 'markRead']);

        // ---- Customer (mobile) — role:customer ----------------------------
        Route::middleware('role:customer')->group(function () {
            Route::get('vin/{vin}', [VinSearchController::class, 'show']);              // UC-03

            Route::get('parts', [CatalogController::class, 'index']);                   // UC-04
            Route::get('parts/{part}', [CatalogController::class, 'show']);             // UC-05
            Route::post('parts/{part}/favorite', [CatalogController::class, 'favorite']);
            Route::delete('parts/{part}/favorite', [CatalogController::class, 'unfavorite']);
            Route::get('favorites', [CatalogController::class, 'favorites']);

            Route::get('cart', [CartController::class, 'index']);                       // UC-06
            Route::post('cart', [CartController::class, 'store']);
            Route::patch('cart/{item}', [CartController::class, 'update']);
            Route::delete('cart/{item}', [CartController::class, 'destroy']);

            Route::post('orders', [CustomerOrderController::class, 'store']);           // UC-06
            Route::get('orders', [CustomerOrderController::class, 'index']);            // UC-09
            Route::get('orders/{order}', [CustomerOrderController::class, 'show']);
            Route::get('orders/{order}/tracking', [CustomerOrderController::class, 'tracking']);
            Route::post('orders/{order}/return', [CustomerOrderController::class, 'requestReturn']); // UC-10
            Route::post('orders/{order}/review', [CustomerOrderController::class, 'review']);        // UC-11

            Route::post('part-requests', [CustomerPartRequestController::class, 'store']);   // UC-07
            Route::get('part-requests', [CustomerPartRequestController::class, 'index']);
            Route::get('part-requests/{partRequest}', [CustomerPartRequestController::class, 'show']);
            Route::post('part-requests/{partRequest}/bids/{bid}/accept', [CustomerPartRequestController::class, 'acceptBid']);
        });

        // ---- Merchant (web dashboard API) — role:merchant + active --------
        Route::prefix('merchant')->middleware(['role:merchant', 'active'])->group(function () {
            Route::get('parts', [InventoryController::class, 'index']);                 // UC-12
            Route::post('parts', [InventoryController::class, 'store']);
            Route::get('parts/{part}', [InventoryController::class, 'show']);
            Route::put('parts/{part}', [InventoryController::class, 'update']);
            Route::delete('parts/{part}', [InventoryController::class, 'destroy']);
            Route::post('parts/{part}/images', [InventoryController::class, 'addImages']);
            Route::delete('parts/{part}/images/{image}', [InventoryController::class, 'deleteImage']);
            Route::patch('parts/{part}/stock', [InventoryController::class, 'setStock']);

            Route::get('part-requests', [MerchantPartRequestController::class, 'index']);    // UC-13
            Route::post('part-requests/{partRequest}/bids', [MerchantPartRequestController::class, 'submitBid']);

            Route::get('orders', [MerchantOrderController::class, 'index']);            // UC-14
            Route::get('orders/{order}', [MerchantOrderController::class, 'show']);
            Route::patch('orders/{order}/accept', [MerchantOrderController::class, 'accept']);
            Route::patch('orders/{order}/reject', [MerchantOrderController::class, 'reject']);
            Route::patch('orders/{order}/ready', [MerchantOrderController::class, 'ready']);
        });

        // ---- Delivery Driver (mobile) — role:driver + active --------------
        Route::prefix('driver')->middleware(['role:driver', 'active'])->group(function () {
            Route::get('deliveries', [DeliveryController::class, 'index']);             // UC-15
            Route::post('deliveries/{order}/accept', [DeliveryController::class, 'accept']);
            Route::patch('deliveries/{order}/status', [DeliveryController::class, 'updateStatus']);
            Route::post('deliveries/{order}/location', [DeliveryController::class, 'pushLocation']);
        });

        // ---- Administrator (API mirror of the Blade panel) — role:admin ---
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            Route::get('users', [AdminUserController::class, 'index']);                 // UC-16
            Route::patch('users/{user}/approve', [AdminUserController::class, 'approve']);
            Route::patch('users/{user}/reject', [AdminUserController::class, 'reject']);
            Route::patch('users/{user}/ban', [AdminUserController::class, 'ban']);

            Route::get('parts/pending', [ModerationController::class, 'pendingParts']);
            Route::patch('parts/{part}/approve', [ModerationController::class, 'approvePart']);
            Route::patch('parts/{part}/reject', [ModerationController::class, 'rejectPart']);

            Route::get('reviews/pending', [ModerationController::class, 'pendingReviews']);
            Route::patch('reviews/{review}/approve', [ModerationController::class, 'approveReview']);
            Route::patch('reviews/{review}/reject', [ModerationController::class, 'rejectReview']);

            Route::get('disputes', [DisputeController::class, 'index']);                // UC-17
            Route::patch('disputes/{dispute}/approve', [DisputeController::class, 'approve']);
            Route::patch('disputes/{dispute}/reject', [DisputeController::class, 'reject']);

            Route::get('conversations/flagged', [ConsultationSupervisionController::class, 'flagged']); // UC-18
            Route::post('conversations/{conversation}/action', [ConsultationSupervisionController::class, 'action']);

            Route::get('analytics', [AnalyticsController::class, 'index']);             // FR-17.4
        });
    });
});
