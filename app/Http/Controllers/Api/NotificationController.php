<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = Notification::where('user_id', $request->user()->id)->latest('id');
        if ($request->boolean('unread')) {
            $query->whereNull('read_at');
        }
        $page = $query->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn (Notification $n) => self::present($n))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'unread' => Notification::where('user_id', $request->user()->id)->whereNull('read_at')->count(),
            ],
        ]);
    }

    /** Lightweight polling endpoint for the foreground notification watcher. */
    public function unread(Request $request)
    {
        $userId = $request->user()->id;
        $unread = Notification::where('user_id', $userId)->whereNull('read_at')->count();
        $latest = Notification::where('user_id', $userId)->latest('id')->limit(5)->get();

        return response()->json([
            'data' => [
                'unread' => $unread,
                'latest' => collect($latest)->map(fn (Notification $n) => self::present($n))->values(),
            ],
        ]);
    }

    public function markRead(Request $request, $id)
    {
        $notification = Notification::where('user_id', $request->user()->id)->findOrFail($id);
        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json(['message' => 'Marked as read.', 'data' => self::present($notification->fresh())]);
    }

    public function markAllRead(Request $request)
    {
        Notification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    public static function present(Notification $n): array
    {
        return [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->title,
            'message' => $n->message,
            'read' => $n->read_at !== null,
            'read_at' => $n->read_at ? $n->read_at->toIso8601String() : null,
            'created_at' => $n->created_at ? $n->created_at->toIso8601String() : null,
            'action_url' => $n->action_url,
        ];
    }
}
