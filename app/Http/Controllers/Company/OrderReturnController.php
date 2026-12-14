<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Services\CompanyContext;
use App\Services\Erp\WastageReturnService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderReturnController extends Controller
{
    public function index(): View
    {
        $returns = OrderReturn::query()->with(['order', 'site', 'warehouse', 'items.product'])->latest()->paginate(15);

        return view('company.returns.index', compact('returns'));
    }

    public function store(Request $request, TenantContext $tenantContext, CompanyContext $companyContext): RedirectResponse
    {
        $tenantId = $tenantContext->getTenantId();
        $companyId = $companyContext->getCompanyId();

        $validated = $request->validate([
            'order_id' => ['nullable', Rule::exists('orders', 'id')->where('tenant_id', $tenantId)],
            'site_id' => ['nullable', Rule::exists('sites', 'id')->where('tenant_id', $tenantId)],
            'warehouse_id' => ['nullable', Rule::exists('warehouses', 'id')->where('tenant_id', $tenantId)],
            'type' => ['required', Rule::in(['site_return', 'store_return'])],
            'date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.ordered_quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.return_quantity' => ['required', 'numeric', 'min:0.001'],
            'items.*.adjust_stock' => ['nullable', 'boolean'],
            'items.*.stock_location' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated, $request, $tenantId, $companyId): void {
            $ret = OrderReturn::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'order_id' => $validated['order_id'] ?? null,
                'site_id' => $validated['site_id'] ?? null,
                'warehouse_id' => $validated['warehouse_id'] ?? null,
                'type' => $validated['type'],
                'date' => $validated['date'],
                'status' => 'pending',
                'reason' => $validated['reason'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($validated['items'] as $item) {
                OrderReturnItem::create([
                    'tenant_id' => $tenantId,
                    'company_id' => $companyId,
                    'order_return_id' => $ret->id,
                    'order_id' => $validated['order_id'] ?? null,
                    'product_id' => $item['product_id'],
                    'ordered_quantity' => $item['ordered_quantity'] ?? 0,
                    'return_quantity' => $item['return_quantity'],
                    'adjust_stock' => (bool) ($item['adjust_stock'] ?? true),
                    'stock_location' => $item['stock_location'] ?? 'main',
                ]);
            }
        });

        return back()->with('status', 'Return recorded.');
    }

    public function approve(Request $request, OrderReturn $orderReturn, WastageReturnService $service): RedirectResponse
    {
        $service->approveReturn($orderReturn, $request->user()?->id);

        return back()->with('status', 'Return approved and stock restored.');
    }
}
