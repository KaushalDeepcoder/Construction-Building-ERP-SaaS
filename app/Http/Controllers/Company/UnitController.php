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
    public function index(): View
    {
        $units = Unit::query()->latest()->paginate(15);

        return view('company.units.index', compact('units'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'short_name' => ['required', 'string', 'max:30', Rule::unique('units', 'short_name')->where('tenant_id', $context->getTenantId())],
        ]);

        Unit::create($validated + ['is_active' => true]);

        return back()->with('status', 'Unit created.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        $unit->delete();

        return back()->with('status', 'Unit deleted.');
    }
}
