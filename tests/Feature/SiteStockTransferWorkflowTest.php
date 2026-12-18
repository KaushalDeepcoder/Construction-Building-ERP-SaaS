<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Site;
use App\Models\SiteStockTransferItem;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\CompanyContext;
use App\Services\Erp\ErpReportService;
use App\Services\Erp\SiteStockService;
use App\Services\Erp\SiteStockTransferService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SiteStockTransferWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function setupContext(): array
    {
        $tenant = Tenant::create(['name' => 'Site Stock Tenant', 'slug' => 'site-stock-tenant', 'code' => 'SST', 'email' => 'sst@example.test', 'status' => 'active']);
        $company = Company::create(['tenant_id' => $tenant->id, 'name' => 'Site Stock Co', 'slug' => 'site-stock-co', 'code' => 'SSC', 'status' => 'active', 'is_default' => true]);
        $user = User::create(['tenant_id' => $tenant->id, 'is_super_admin' => false, 'name' => 'Stock User', 'email' => 'stock@example.test', 'password' => Hash::make('Secret@123'), 'status' => 'active']);
        app(TenantContext::class)->setTenant($tenant);
        app(CompanyContext::class)->setCompany($company);

        $category = Category::create(['name' => 'Site materials', 'slug' => 'site-materials', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Bag', 'short_name' => 'bag', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => 'BAG-001', 'name' => 'Cement bag', 'purchase_price' => 10, 'selling_price' => 15, 'is_active' => true]);
        $source = Site::create(['code' => 'SRC', 'name' => 'Source Site', 'status' => 'active']);
        $destination = Site::create(['code' => 'DST', 'name' => 'Destination Site', 'status' => 'active']);
        $user->assignedSites()->attach([
            $source->id => ['tenant_id' => $tenant->id, 'company_id' => $company->id],
            $destination->id => ['tenant_id' => $tenant->id, 'company_id' => $company->id],
        ]);

        return [$tenant, $company, $user, $product, $source, $destination];
    }

    public function test_transfer_deducts_on_dispatch_and_adds_on_receipt_once(): void
    {
        [, , $user, $product, $source, $destination] = $this->setupContext();
        $stock = app(SiteStockService::class);
        $stock->change($source->id, $product->id, 100, 'in', 'main', (object) ['id' => 1], $user->id, 'Opening site stock');

        $service = app(SiteStockTransferService::class);
        $transfer = $service->create([
            'reference_no' => 'SST-001', 'from_site_id' => $source->id, 'to_site_id' => $destination->id,
            'transfer_date' => now()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 25, 'location' => 'main']],
        ], $user->id);

        $this->assertSame('pending_approval', $transfer->status);
        $this->assertSame(100.0, $stock->balance($source->id, $product->id));
        $this->assertSame(0.0, $stock->balance($destination->id, $product->id));

        $transfer = $service->approve($transfer, $user->id);
        $this->assertSame('approved', $transfer->status);
        $transfer = $service->dispatch($transfer, $user->id);
        $this->assertSame('in_transit', $transfer->status);
        $this->assertSame(75.0, $stock->balance($source->id, $product->id));
        $this->assertSame(0.0, $stock->balance($destination->id, $product->id));

        $transfer = $service->receive($transfer, $user->id);
        $this->assertSame('received', $transfer->status);
        $this->assertSame(75.0, $stock->balance($source->id, $product->id));
        $this->assertSame(25.0, $stock->balance($destination->id, $product->id));
        $this->assertSame(3, StockMovement::query()->where('reference_type', SiteStockTransferItem::class)->count());
        $this->assertSame(25.0, (float) $transfer->items->first()->received_quantity);

        try {
            $service->receive($transfer, $user->id);
            $this->fail('A received transfer must not be receivable twice.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(25.0, $stock->balance($destination->id, $product->id));
    }

    public function test_dispatch_cannot_oversell_and_keeps_transfer_approved(): void
    {
        [, , $user, $product, $source, $destination] = $this->setupContext();
        $service = app(SiteStockTransferService::class);
        $transfer = $service->create([
            'reference_no' => 'SST-002', 'from_site_id' => $source->id, 'to_site_id' => $destination->id,
            'transfer_date' => now()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 5]],
        ], $user->id);
        $transfer = $service->approve($transfer, $user->id);

        try {
            $service->dispatch($transfer, $user->id);
            $this->fail('Dispatch without sufficient stock must fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertSame('approved', $transfer->fresh()->status);
        $this->assertSame(0.0, app(SiteStockService::class)->balance($destination->id, $product->id));
        $this->assertSame(0, StockMovement::query()->where('reference_type', SiteStockTransferItem::class)->count());
    }

    public function test_pending_transfer_can_be_cancelled_but_dispatched_transfer_cannot(): void
    {
        [, , $user, $product, $source, $destination] = $this->setupContext();
        $stock = app(SiteStockService::class);
        $stock->change($source->id, $product->id, 10, 'in', 'main', (object) ['id' => 3], $user->id);
        $service = app(SiteStockTransferService::class);
        $cancelled = $service->create([
            'reference_no' => 'SST-CANCEL', 'from_site_id' => $source->id, 'to_site_id' => $destination->id,
            'transfer_date' => now()->toDateString(), 'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ], $user->id);
        $cancelled = $service->cancel($cancelled, $user->id);
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame(10.0, $stock->balance($source->id, $product->id));

        $inTransit = $service->create([
            'reference_no' => 'SST-TRANSIT', 'from_site_id' => $source->id, 'to_site_id' => $destination->id,
            'transfer_date' => now()->toDateString(), 'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ], $user->id);
        $inTransit = $service->approve($inTransit, $user->id);
        $inTransit = $service->dispatch($inTransit, $user->id);

        try {
            $service->cancel($inTransit, $user->id);
            $this->fail('A dispatched transfer must not be cancelled without a reversal workflow.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }
        $this->assertSame(8.0, $stock->balance($source->id, $product->id));
    }

    public function test_transfer_cannot_reference_a_site_from_another_company(): void
    {
        [$tenant, , $user, $product, $source] = $this->setupContext();
        $otherCompany = Company::create(['tenant_id' => $tenant->id, 'name' => 'Other Co', 'slug' => 'other-co', 'code' => 'OTHER', 'status' => 'active']);
        $otherSite = Site::create(['tenant_id' => $tenant->id, 'company_id' => $otherCompany->id, 'code' => 'OTHER-SITE', 'name' => 'Other Site', 'status' => 'active']);

        try {
            app(SiteStockTransferService::class)->create([
                'reference_no' => 'SST-003', 'from_site_id' => $source->id, 'to_site_id' => $otherSite->id,
                'transfer_date' => now()->toDateString(),
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ], $user->id);
            $this->fail('Cross-company site transfer must fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('from_site_id', $exception->errors());
        }

        $this->assertDatabaseCount('site_stock_transfers', 0);
        $this->assertDatabaseCount('site_stock_transfer_items', 0);
    }

    public function test_transfer_rejects_sites_not_assigned_to_the_actor(): void
    {
        [, , $user, $product, $source] = $this->setupContext();
        $unassignedSite = Site::create(['code' => 'NO-ACCESS', 'name' => 'Unassigned Site', 'status' => 'active']);

        try {
            app(SiteStockTransferService::class)->create([
                'reference_no' => 'SST-NO-ACCESS', 'from_site_id' => $source->id, 'to_site_id' => $unassignedSite->id,
                'transfer_date' => now()->toDateString(),
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ], $user->id);
            $this->fail('A user must not create transfers involving an unassigned site.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('site_id', $exception->errors());
        }

        $this->assertDatabaseCount('site_stock_transfers', 0);
    }

    public function test_site_balances_are_company_and_site_scoped(): void
    {
        [$tenant, $company, $user, $product, $source, $destination] = $this->setupContext();
        $stock = app(SiteStockService::class);
        $reference = (object) ['id' => 1];
        $stock->change($source->id, $product->id, 12, 'in', 'main', $reference, $user->id);
        $stock->change($source->id, $product->id, 12, 'in', 'main', $reference, $user->id);

        $this->assertSame(12.0, $stock->balance($source->id, $product->id));
        $this->assertSame(0.0, $stock->balance($destination->id, $product->id));
        $this->assertDatabaseHas('site_stock_balances', ['tenant_id' => $tenant->id, 'company_id' => $company->id, 'site_id' => $source->id, 'product_id' => $product->id, 'quantity' => 12]);
        $this->assertSame(1, StockMovement::query()->where('idempotency_key', '!=', '')->count());
    }

    public function test_site_stock_report_applies_site_filter(): void
    {
        [, , $user, $product, $source, $destination] = $this->setupContext();
        app(SiteStockService::class)->change($source->id, $product->id, 12, 'in', 'main', (object) ['id' => 2], $user->id);

        $reports = app(ErpReportService::class);
        $all = $reports->siteStockReport();
        $destinationOnly = $reports->siteStockReport(['site_id' => $destination->id]);

        $this->assertSame(1, $all->total());
        $this->assertSame(0, $destinationOnly->total());
        $this->assertSame($source->id, $all->items()[0]->site_id);
    }
}
