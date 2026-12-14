<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\Warehouse;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WarehouseController extends Controller
{
    public function index(): View
    {
        $warehouses = Warehouse::query()->with('site')->latest()->paginate(15);
        $sites = Site::query()->orderBy('name')->get();

        return view('company.warehouses.index', compact('warehouses', 'sites'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('warehouses', 'code')->where('tenant_id', $tenantId)],
            'name' => ['required', 'string', 'max:191'],
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        Warehouse::create($validated + ['is_active' => true]);

        return back()->with('status', 'Warehouse created.');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        $warehouse->delete();

        return back()->with('status', 'Warehouse deleted.');
    }
}
