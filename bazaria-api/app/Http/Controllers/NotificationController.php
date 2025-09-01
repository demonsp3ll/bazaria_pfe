<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->user()->notifications()->latest();

        if ($request->boolean('unread')) {
            $q->whereNull('read_at');
        }

        $perPage = min(50, max(1, (int) $request->input('per_page', 20)));
        return $q->paginate($perPage);
    }

    public function unreadCount(Request $request)
    {
        
        return $request->user()->unreadNotifications()->count();
    }


    public function markRead(Request $request, ?string $id = null)
    {
        $user = $request->user();

        if ($id) {
            $updated = $user->notifications()
                ->whereKey($id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            if (!$updated) {
                return response()->json(['message' => 'Notification not found'], 404);
            }

            return response()->json(['message' => 'Marked as read']);
        }

        $ids = collect((array) $request->input('ids', []))
            ->take(100)
            ->filter()
            ->values()
            ->all();

        if (empty($ids)) {
            return response()->json(['message' => 'No notification IDs provided'], 422);
        }

        $user->notifications()
            ->whereIn('id', $ids)
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Marked as read']);
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return response()->json(['message' => 'All marked as read']);
    }
}
