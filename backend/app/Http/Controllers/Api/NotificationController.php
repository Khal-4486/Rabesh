<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * In-app notification feed (API_CONTRACT.md "Notifications"). Mirrors the FCM
 * pushes: paginated list + mark-read.
 */
class NotificationController extends Controller
{
    /**
     * Paginated notifications for the authenticated user, newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = (int) $request->integer('per_page', 20);
        $perPage = max(1, min($perPage, 100));

        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate($perPage);

        return NotificationResource::collection($notifications)
            ->additional([
                'meta' => [
                    'unread_count' => $request->user()->unreadNotifications()->count(),
                ],
            ])
            ->response();
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->first();

        if ($notification === null) {
            return response()->json(['message' => __('messages.notifications.not_found')], 404);
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json(['data' => new NotificationResource($notification->fresh())]);
    }
}
