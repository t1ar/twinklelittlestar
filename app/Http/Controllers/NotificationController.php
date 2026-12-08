<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = (string) $request->query('filter', 'all');
        $allowedFilters = ['all', 'unread', 'social', 'community', 'mod_queue', 'security'];
        if (! in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }

        $query = $user->notifications()->latest();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filter !== 'all') {
            $query->where('data->category', $filter);
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = $user->unreadNotifications()->count();

        return view('notifications.index', compact('notifications', 'filter', 'unreadCount', 'user'));
    }

    public function summary(Request $request)
    {
        $user = $request->user();
        $unreadCount = $user->unreadNotifications()->count();
        $items = $user->notifications()
            ->latest()
            ->take(8)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'category' => (string) ($n->data['category'] ?? 'community'),
                'title' => (string) ($n->data['title'] ?? 'Notification'),
                'body' => (string) ($n->data['body'] ?? ''),
                'read' => $n->read_at !== null,
                'created_at_human' => $n->created_at?->diffForHumans() ?? '',
                'open_url' => route('notifications.open', $n->id),
            ])
            ->values();

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $items,
        ]);
    }

    public function open(Request $request, string $notification)
    {
        $record = $request->user()->notifications()->findOrFail($notification);
        if ($record->read_at === null) {
            $record->markAsRead();
        }

        $url = (string) ($record->data['url'] ?? '');
        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return redirect($url);
        }

        return redirect()->route('notifications.index');
    }

    public function markRead(Request $request, string $notification)
    {
        $record = $request->user()->notifications()->findOrFail($notification);
        if ($record->read_at === null) {
            $record->markAsRead();
        }

        return back();
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => 0]);
        }

        return back()->with('status', 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $notification)
    {
        $record = $request->user()->notifications()->findOrFail($notification);
        $record->delete();

        return back()->with('status', 'Notification deleted.');
    }

    public function clearRead(Request $request)
    {
        $request->user()->readNotifications()->delete();

        return back()->with('status', 'Read notifications cleared.');
    }

    public function updatePreferences(Request $request)
    {
        $data = $request->validate([
            'notify_social' => ['nullable', 'boolean'],
            'notify_community' => ['nullable', 'boolean'],
            'notify_mod_queue' => ['nullable', 'boolean'],
        ]);

        $request->user()->update([
            'notify_social' => (bool) ($data['notify_social'] ?? false),
            'notify_community' => (bool) ($data['notify_community'] ?? false),
            'notify_mod_queue' => (bool) ($data['notify_mod_queue'] ?? false),
        ]);

        return back()->with('status', 'Notification preferences saved.');
    }
}
