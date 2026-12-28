<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = Notification::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function dropdown(Request $request)
    {
        $user = $request->user();
        $items = Notification::where('user_id', $user->id)->latest()->limit(10)->get();
        $unread = Notification::where('user_id', $user->id)->whereNull('read_at')->count();

        return response()->json([
            'unread' => $unread,
            'items' => $items->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => \Illuminate\Support\Str::limit($n->message, 110),
                'type' => $n->type,
                'read' => $n->read_at !== null,
                'time' => $n->created_at ? $n->created_at->diffForHumans() : '',
                'url' => $n->action_url,
            ]),
        ]);
    }

    public function markRead(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return $notification->action_url ? redirect($notification->action_url) : back();
    }

    public function markAllRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }
}
