<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(): View
    {
        return view('app.support.index', [
            'tickets' => SupportTicket::latest()->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'category' => ['required', 'in:general,billing,technical,onboarding,reconciliation'],
            'priority' => ['required', 'in:low,normal,high,urgent'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $ticket = SupportTicket::create($data + [
            'organization_id' => app('currentOrganization')->id,
            'user_id' => auth()->id(),
            'reference' => 'TKT-'.strtoupper(substr(md5(microtime()), 0, 6)),
            'status' => 'open',
        ]);

        AuditLog::record('support.ticket_created', [
            'outcome' => 'success',
            'auditable_type' => SupportTicket::class,
            'auditable_id' => $ticket->id,
        ]);

        return back()->with('status', 'Ticket '.$ticket->reference.' raised. Our team will respond shortly.');
    }

    public function show(SupportTicket $ticket): View
    {
        return view('app.support.show', [
            'ticket' => $ticket->load('replies.user'),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $ticket->replies()->create([
            'user_id' => auth()->id(),
            'body' => $data['body'],
            'is_internal' => false,
        ]);
        $ticket->update(['status' => 'open', 'last_reply_at' => now()]);

        return back()->with('status', 'Reply sent.');
    }
}
