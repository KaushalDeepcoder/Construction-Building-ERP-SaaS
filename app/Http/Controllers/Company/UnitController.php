<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        $query = Unit::query();
        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('short_name', 'like', "%{$search}%"));
        }
        $status = $request->input('status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }
        $units = $query->latest()->paginate(15)->withQueryString();

        return view('company.units.index', compact('units'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'short_name' => ['required', 'string', 'max:30', Rule::unique('units', 'short_name')->where('tenant_id', $context->getTenantId())],
            'is_active' => ['nullable', 'boolean'],
        ]);

        Unit::create([
            'name' => $validated['name'],
            'short_name' => $validated['short_name'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', 'Unit created.');
    }

    public function edit(Unit $unit): View
    {
        return view('company.units.edit', compact('unit'));
    }

    public function update(Request $request, Unit $unit, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'short_name' => ['required', 'string', 'max:30', Rule::unique('units', 'short_name')->where('tenant_id', $context->getTenantId())->ignore($unit->id)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $unit->update([
            'name' => $validated['name'],
            'short_name' => $validated['short_name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('company.units.index')->with('status', 'Unit updated.');
    }

    public function toggleStatus(Unit $unit): RedirectResponse
    {
        $unit->update(['is_active' => ! $unit->is_active]);

        return back()->with('status', 'Unit status updated.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        $unit->delete();

        return back()->with('status', 'Unit deleted.');
    }
}
