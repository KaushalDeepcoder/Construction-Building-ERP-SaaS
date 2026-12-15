<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(): View
    {
        $tickets = SupportTicket::query()
            ->with('replier')
            ->latest()
            ->paginate(15);

        return view('company.support.index', compact('tickets'));
    }

    public function store(Request $request, TenantContext $tenantContext): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:191'],
            'category' => ['nullable', 'string', 'max:60'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        SupportTicket::create([
            'ticket_number' => 'TKT-'.strtoupper(Str::random(8)),
            'tenant_id' => $tenantContext->getTenantId(),
            'user_id' => $request->user()->id,
            'subject' => $validated['subject'],
            'category' => $validated['category'] ?? 'general',
            'priority' => $validated['priority'],
            'status' => 'open',
            'message' => $validated['message'],
        ]);

        return redirect()->route('company.support.index')->with('status', 'Support ticket submitted.');
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['user', 'replier']);

        return view('company.support.show', compact('ticket'));
    }
}
