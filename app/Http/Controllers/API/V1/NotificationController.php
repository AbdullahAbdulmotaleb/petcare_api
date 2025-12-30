<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\API\V1\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * GET /notifications
     * List authenticated user's notifications (optionally unread only, paginated).
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Notification::where('user_id', $user->id)
            ->latest();

        if ($request->boolean('unread_only')) {
            $query->unread();
        }

        $notifications = $query->paginate(
            perPage: $request->integer('per_page', 15)
        );

        return NotificationResource::collection($notifications);
    }

    /**
     * GET /notifications/{id}
     * Show a single notification belonging to the authenticated user.
     */
    public function show(Request $request, string $id)
    {
        $notification = Notification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        return new NotificationResource($notification);
    }

    /**
     * PATCH /notifications/{id}
     * Mark a notification as read or unread.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'is_read' => ['required', 'boolean'],
        ]);

        $notification = Notification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notification->read_at = $validated['is_read'] ? now() : null;
        $notification->save();

        return new NotificationResource($notification);
    }

    /**
     * DELETE /notifications/{id}
     * Delete a notification (only for the owner).
     */
    public function destroy(Request $request, string $id)
    {
        $notification = Notification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notification->delete();

        return response()->json([
            'message' => 'Notification deleted successfully',
        ]);
    }

    /**
     * PATCH /notifications/mark-all-read
     * Mark all current user's notifications as read.
     */
    public function markAllRead(Request $request)
    {
        $user = $request->user();

        Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'message' => 'All notifications marked as read',
        ]);
    }

    /**
     * GET /notifications/unread-count
     * Get the number of unread notifications for the user.
     */
    public function unreadCount(Request $request)
    {
        $count = Notification::where('user_id', $request->user()->id)
            ->unread()
            ->count();

        return response()->json([
            'count' => $count,
        ]);
    }

    /**
     * PATCH /notifications/{id}/read
     * Mark a single notification as read.
     */
    public function markAsRead(Request $request, string $id)
    {
        $notification = Notification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        if (!$notification->read_at) {
            $notification->read_at = now();
            $notification->save();
        }

        return new NotificationResource($notification);
    }
}
