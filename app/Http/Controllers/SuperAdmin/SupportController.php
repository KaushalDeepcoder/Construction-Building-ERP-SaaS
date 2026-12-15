<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $query = SupportTicket::query()->with(['tenant', 'user']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }

        $tickets = $query->latest()->paginate(15)->withQueryString();

        return view('admin.support.index', compact('tickets'));
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['tenant', 'user', 'replier']);

        return view('admin.support.show', compact('ticket'));
    }

    public function update(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
            'admin_reply' => ['nullable', 'string', 'max:5000'],
        ]);

        $ticket->update([
            'status' => $validated['status'],
            'admin_reply' => $validated['admin_reply'] ?? $ticket->admin_reply,
            'replied_by' => ! empty($validated['admin_reply']) ? $request->user()->id : $ticket->replied_by,
            'replied_at' => ! empty($validated['admin_reply']) ? now() : $ticket->replied_at,
            'resolved_at' => in_array($validated['status'], ['resolved', 'closed'], true) ? ($ticket->resolved_at ?? now()) : null,
        ]);

        AuditLog::create([
            'tenant_id' => $ticket->tenant_id,
            'user_id' => $request->user()?->id,
            'event' => 'support_ticket.updated',
            'auditable_type' => SupportTicket::class,
            'auditable_id' => $ticket->id,
            'new_values' => ['status' => $validated['status']],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', 'Support ticket updated successfully.');
    }
}
