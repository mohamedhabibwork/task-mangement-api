<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\HasCaching;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class NotificationController extends Controller
{
    use HasCaching;

    /**
     * Get user's notifications.
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        // Create cache key based on user and filters
        $cacheKey = $this->getNotificationsCacheKey($user, $request);
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey);
        $etagResponse = $this->checkEtag($request, $etag);
        if ($etagResponse) {
            return $etagResponse;
        }
        
        $data = Cache::remember($cacheKey, 300, function () use ($user, $request) {
            $notifications = $user->notifications()
                ->when($request->has('unread'), function ($query) use ($request) {
                    if ($request->boolean('unread')) {
                        $query->whereNull('read_at');
                    }
                })
                ->latest()
                ->paginate(15);

            return [
                'data' => $notifications,
                'unread_count' => $user->unreadNotifications()->count(),
            ];
        });

        return $this->addCacheHeaders(
            response()->success($data, 'Notifications retrieved successfully'),
            $etag
        );
    }

    /**
     * Mark notification as read.
     */
    public function markAsRead(string $id): JsonResponse
    {
        $user = auth()->user();
        $notification = $user->notifications()->findOrFail($id);
        
        $notification->markAsRead();

        // Clear related caches
        $this->clearNotificationCaches($user);

        return response()->success(null, 'Notification marked as read');
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead(): JsonResponse
    {
        $user = auth()->user();
        $user->unreadNotifications->markAsRead();

        // Clear related caches
        $this->clearNotificationCaches($user);

        return response()->success(null, 'All notifications marked as read');
    }

    /**
     * Delete a notification.
     */
    public function destroy(string $id): JsonResponse
    {
        $user = auth()->user();
        $notification = $user->notifications()->findOrFail($id);
        
        $notification->delete();

        // Clear related caches
        $this->clearNotificationCaches($user);

        return response()->success(null, 'Notification deleted');
    }

    /**
     * Get unread notifications count.
     */
    public function unreadCount(): JsonResponse
    {
        $user = auth()->user();
        $cacheKey = "unread_count_user_{$user->id}";
        
        // Check ETag
        $etag = $this->generateEtag($cacheKey);
        $etagResponse = $this->checkEtag(request(), $etag);
        if ($etagResponse) {
            return $etagResponse;
        }
        
        $unreadCount = Cache::remember($cacheKey, 60, function () use ($user) {
            return $user->unreadNotifications()->count();
        });
        
        return $this->addCacheHeaders(
            response()->success([
                'unread_count' => $unreadCount
            ], 'Unread count retrieved successfully'),
            $etag,
            60
        );
    }

    /**
     * Generate cache key for notifications
     */
    private function getNotificationsCacheKey($user, Request $request): string
    {
        $filters = [
            'user_id' => $user->id,
            'unread' => $request->get('unread'),
            'page' => $request->get('page', 1),
        ];
        
        return $this->generateCacheKey('notifications', $filters);
    }

    /**
     * Clear related notification caches
     */
    private function clearNotificationCaches($user): void
    {
        $this->clearCaches([
            "notifications_user_{$user->id}",
            "unread_count_user_{$user->id}",
        ]);
    }
} 