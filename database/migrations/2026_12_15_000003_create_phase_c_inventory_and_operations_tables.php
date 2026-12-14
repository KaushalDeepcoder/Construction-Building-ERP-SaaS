<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['purchases', 'purchase_items', 'purchase_returns', 'sales', 'sale_items', 'sale_returns', 'wastages', 'warehouse_transfers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->foreignId('company_id')->nullable()->after('tenant_id')->constrained('companies')->nullOnDelete();
                $table->index(['tenant_id', 'company_id'], "{$tableName}_tenant_company_idx");
            });
        }

        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('other_charges', 15, 2)->default(0.00)->after('subtotal');
            $table->string('other_charges_note', 255)->nullable()->after('other_charges');
            $table->decimal('vat_percent', 5, 2)->default(15.00)->after('other_charges_note');
            $table->string('currency', 10)->default('USD')->after('total_amount');
            $table->decimal('exchange_rate', 15, 6)->default(1.000000)->after('currency');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->string('stock_location', 100)->nullable()->after('line_total');
        });

        Schema::table('warehouse_transfers', function (Blueprint $table) {
            $table->foreignId('from_site_id')->nullable()->after('to_warehouse_id')->constrained('sites')->nullOnDelete();
            $table->foreignId('to_site_id')->nullable()->after('from_site_id')->constrained('sites')->nullOnDelete();
            $table->string('transfer_status', 30)->default('pending')->after('transfer_date')->index();
            $table->date('expected_delivery_date')->nullable()->after('transfer_status');
        });

        Schema::table('wastages', function (Blueprint $table) {
            $table->string('type', 30)->default('store_wastage')->after('company_id');
            $table->string('status', 30)->default('pending')->after('reason')->index();
            $table->foreignId('created_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->enum('adjustment_type', ['in', 'out', 'adjustment'])->index();
            $table->decimal('quantity', 15, 3);
            $table->decimal('balance_after', 15, 3)->default(0.000);
            $table->string('location', 100)->default('main')->index();
            $table->string('reference_type', 191)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('name', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('status')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id'], 'stock_mov_ref_idx');
            $table->index(['tenant_id', 'company_id', 'product_id', 'location'], 'stock_mov_scope_idx');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('order_number', 60);
            $table->foreignId('site_id')->constrained('sites')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('site_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('transport_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('generated_purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->date('expected_delivery_date')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->string('priority', 30)->default('normal');
            $table->boolean('is_lpo')->default(false)->index();
            $table->boolean('is_custom_product')->default(false);
            $table->boolean('is_transport')->default(false);
            $table->string('driver_name', 191)->nullable();
            $table->string('vehicle_number', 100)->nullable();
            $table->string('drop_location', 255)->nullable();
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('other_charges', 15, 2)->default(0.00);
            $table->string('other_charges_note', 255)->nullable();
            $table->decimal('vat_percent', 5, 2)->default(15.00);
            $table->decimal('total_vat', 15, 2)->default(0.00);
            $table->decimal('grand_total', 15, 2)->default(0.00);
            $table->json('product_status')->nullable();
            $table->text('note')->nullable();
            $table->text('rejected_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'order_number']);
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->decimal('line_total', 15, 2)->default(0.00);
            $table->boolean('deduct_stock')->default(true);
            $table->string('deduction_store', 100)->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamps();
        });

        Schema::create('order_custom_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('custom_note', 255)->nullable();
            $table->json('product_details')->nullable();
            $table->decimal('quantity', 15, 3)->default(1.000);
            $table->timestamps();
        });

        Schema::create('order_custom_product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('order_custom_product_id')->constrained('order_custom_products')->cascadeOnDelete();
            $table->string('image_path', 255);
            $table->timestamps();
        });

        Schema::create('sales_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('site_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('number', 60);
            $table->string('status', 30)->default('draft')->index();
            $table->date('invoice_date');
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('total_discount', 15, 2)->default(0.00);
            $table->decimal('total_vat', 15, 2)->default(0.00);
            $table->decimal('grand_total', 15, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'company_id', 'status']);
        });

        Schema::create('sales_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('sales_invoice_id')->constrained('sales_invoices')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('description', 255);
            $table->string('unit', 50)->nullable();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->decimal('discount', 15, 2)->default(0.00);
            $table->decimal('vat_percent', 5, 2)->default(0.00);
            $table->decimal('vat_amount', 15, 2)->default(0.00);
            $table->decimal('line_total', 15, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('wastage_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('wastage_id')->constrained('wastages')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('wastage_qty', 15, 3);
            $table->string('unit_type', 50)->nullable();
            $table->boolean('adjust_stock')->default(true);
            $table->string('stock_location', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('type', 30)->default('site_return');
            $table->date('date');
            $table->string('status', 30)->default('pending')->index();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('order_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('order_return_id')->constrained('order_returns')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('ordered_quantity', 15, 3)->default(0.000);
            $table->decimal('return_quantity', 15, 3);
            $table->string('unit_type', 50)->nullable();
            $table->boolean('adjust_stock')->default(true);
            $table->string('stock_location', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_returns');
        Schema::dropIfExists('wastage_items');
        Schema::dropIfExists('sales_invoice_items');
        Schema::dropIfExists('sales_invoices');
        Schema::dropIfExists('order_custom_product_images');
        Schema::dropIfExists('order_custom_products');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('stock_movements');

        Schema::table('wastages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['type', 'status']);
        });

        Schema::table('warehouse_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('from_site_id');
            $table->dropConstrainedForeignId('to_site_id');
            $table->dropColumn(['transfer_status', 'expected_delivery_date']);
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('stock_location');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['other_charges', 'other_charges_note', 'vat_percent', 'currency', 'exchange_rate']);
        });

        foreach (['warehouse_transfers', 'wastages', 'sale_returns', 'sale_items', 'sales', 'purchase_returns', 'purchase_items', 'purchases'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex("{$tableName}_tenant_company_idx");
                $table->dropConstrainedForeignId('company_id');
            });
        }
    }
};
