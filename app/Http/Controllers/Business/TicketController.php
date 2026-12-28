<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = SupportTicket::with('responder')->latest();
        if (! $user->isBusinessAdmin()) {
            $query->where('user_id', $user->id);
        }
        $tickets = $query->paginate(12);

        return view('business.tickets.index', compact('tickets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:5000'],
            'priority' => ['required', 'in:low,normal,high'],
        ]);
        $ticket = SupportTicket::create([
            'business_id' => $request->user()->business_id,
            'user_id' => $request->user()->id,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'priority' => $data['priority'],
            'status' => 'open',
        ]);
        ActivityLogger::log('support.created', 'Support ticket #' . $ticket->id . ' created: ' . $ticket->subject, $ticket);

        return redirect()->route('admin.tickets.show', $ticket)->with('success', 'Support ticket submitted.');
    }

    public function show(Request $request, SupportTicket $ticket)
    {
        $user = $request->user();
        abort_unless((int) $ticket->business_id === (int) $user->business_id, 404);
        abort_if(! $user->isBusinessAdmin() && (int) $ticket->user_id !== (int) $user->id, 403);
        $ticket->load(['user', 'responder']);

        return view('business.tickets.show', compact('ticket'));
    }
}
