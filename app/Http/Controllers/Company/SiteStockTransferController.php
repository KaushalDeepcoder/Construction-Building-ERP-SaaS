<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SiteStockBalance;
use App\Models\SiteStockTransfer;
use App\Services\CompanyContext;
use App\Services\Erp\SiteStockTransferService;
use App\Services\SiteAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteStockTransferController extends Controller
{
    public function index(CompanyContext $companyContext, SiteAccessService $siteAccess): View
    {
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);
        $sitesQuery = $siteAccess->queryFor(request()->user(), $company);
        $siteIds = (clone $sitesQuery)->pluck('sites.id')->map(fn ($id) => (int) $id);
        $transfers = SiteStockTransfer::query()->with(['fromSite', 'toSite', 'items.product'])
            ->whereIn('from_site_id', $siteIds)->whereIn('to_site_id', $siteIds)->latest()->paginate(20);

        return view('company.site_stock_transfers.index', [
            'transfers' => $transfers,
            'sites' => $sitesQuery->where('status', 'active')->orderBy('name')->get(),
            'products' => Product::query()->with(['images', 'unit'])->where('is_active', true)->orderBy('name')->get(),
            'stock' => SiteStockBalance::query()->with(['site', 'product'])->where('company_id', $company->id)->whereIn('site_id', $siteIds)->where('quantity', '>', 0)->orderBy('site_id')->orderBy('product_id')->paginate(25, ['*'], 'stock_page'),
        ]);
    }

    public function store(Request $request, SiteStockTransferService $service): RedirectResponse
    {
        $company = app(CompanyContext::class)->getCompany();
        abort_unless($company, 403);
        $companyId = $company->id;
        $tenantId = $company->tenant_id;
        $validated = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:60', Rule::unique('site_stock_transfers', 'reference_no')->where('company_id', $companyId)],
            'from_site_id' => ['required', 'integer', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))],
            'to_site_id' => ['required', 'integer', 'different:from_site_id', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'))],
            'transfer_date' => ['nullable', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
            'items.*.location' => ['nullable', 'string', 'max:100'],
        ]);
        $validated['reference_no'] = ! empty($validated['reference_no'])
            ? $validated['reference_no']
            : 'TRF-'.strtoupper(Str::random(6));
        $validated['transfer_date'] = ! empty($validated['transfer_date'])
            ? $validated['transfer_date']
            : now()->toDateString();
        $service->create($validated, (int) $request->user()->id);

        return back()->with('status', 'Site stock transfer submitted for approval.');
    }

    public function approve(SiteStockTransfer $transfer, Request $request, SiteStockTransferService $service): RedirectResponse
    {
        $service->approve($transfer, (int) $request->user()->id);

        return back()->with('status', 'Transfer approved.');
    }

    public function dispatch(SiteStockTransfer $transfer, Request $request, SiteStockTransferService $service): RedirectResponse
    {
        $service->dispatch($transfer, (int) $request->user()->id);

        return back()->with('status', 'Transfer dispatched; source stock was deducted.');
    }

    public function receive(SiteStockTransfer $transfer, Request $request, SiteStockTransferService $service): RedirectResponse
    {
        $service->receive($transfer, (int) $request->user()->id);

        return back()->with('status', 'Transfer received; destination stock was updated.');
    }

    public function reject(SiteStockTransfer $transfer, Request $request, SiteStockTransferService $service): RedirectResponse
    {
        $service->reject($transfer, (int) $request->user()->id);

        return back()->with('status', 'Transfer rejected.');
    }

    public function cancel(SiteStockTransfer $transfer, Request $request, SiteStockTransferService $service): RedirectResponse
    {
        $service->cancel($transfer, (int) $request->user()->id);

        return back()->with('status', 'Transfer cancelled.');
    }
}
