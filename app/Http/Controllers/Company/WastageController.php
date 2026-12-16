<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Site;
use App\Models\Warehouse;
use App\Models\Wastage;
use App\Services\CompanyContext;
use App\Services\ErpLedgerService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WastageController extends Controller
{
    public function index(Request $request, CompanyContext $companyContext): View
    {
        $query = Wastage::query()->with(['warehouse', 'site', 'product.unit']);

        if ($siteId = $request->input('site_id')) {
            $query->where('site_id', $siteId);
        }
        if ($warehouseId = $request->input('warehouse_id')) {
            $query->where('warehouse_id', $warehouseId);
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"))
                    ->orWhereHas('site', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $wastages = $query->latest('id')->paginate(15)->withQueryString();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.wastage.index', compact('wastages', 'warehouses', 'sites', 'defaultCurrencyCode'));
    }

    public function create(): View
    {
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $sites = Site::query()->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)->with('unit')->orderBy('name')->get();

        return view('company.wastage.create', compact('warehouses', 'sites', 'products'));
    }

    public function store(Request $request, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        $tenantId = $context->getTenantId();
        $validated = $request->validate([
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'wastage_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $ledger->recordWastage($tenantId, $validated);

        return redirect()->route('company.wastage.index')->with('status', 'Wastage recorded and stock deducted.');
    }

    public function show(Wastage $wastage, CompanyContext $companyContext): View
    {
        $wastage->load(['warehouse', 'site', 'product.unit']);
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.wastage.show', compact('wastage', 'defaultCurrencyCode'));
    }

    public function destroy(Wastage $wastage, TenantContext $context, ErpLedgerService $ledger): RedirectResponse
    {
        DB::transaction(function () use ($wastage, $context, $ledger): void {
            if ($wastage->warehouse_id && $wastage->product_id) {
                $ledger->adjustStock($context->getTenantId(), (int) $wastage->warehouse_id, (int) $wastage->product_id, (float) $wastage->quantity);
            }
            $wastage->delete();
        });

        return redirect()->route('company.wastage.index')->with('status', 'Wastage deleted and stock restored.');
    }
}
