<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function index(Request $request)
    {
        $query = SupportTicket::with(['business', 'user'])->latest();
        if ($request->user()->isDemo()) {
            $demoBizIds = Business::where('is_demo', true)->pluck('id')->all();
            $query->whereIn('business_id', $demoBizIds);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('subject', 'like', "%{$q}%")->orWhere('message', 'like', "%{$q}%");
            });
        }
        $tickets = $query->paginate(15)->withQueryString();

        return view('superadmin.tickets.index', compact('tickets'));
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->load(['business', 'user', 'responder']);

        return view('superadmin.tickets.show', compact('ticket'));
    }

    public function respond(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'response' => ['required', 'string', 'max:5000'],
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
        ]);

        $ticket->update([
            'response' => $data['response'],
            'status' => $data['status'],
            'responded_by' => $request->user()->id,
            'responded_at' => now(),
        ]);

        if ($ticket->user) {
            NotificationService::notify($ticket->user, 'support_reply', 'Support replied to: ' . $ticket->subject, $data['response'], ['ticket_id' => $ticket->id], route($ticket->user->isSuperAdmin() ? 'superadmin.tickets.show' : 'admin.tickets.show', $ticket->id), $ticket->business_id);
        }
        ActivityLogger::log('support.responded', 'Support ticket #' . $ticket->id . ' updated (' . $data['status'] . ')', $ticket, [], $ticket->business_id);

        return back()->with('success', 'Ticket response saved.');
    }
}
