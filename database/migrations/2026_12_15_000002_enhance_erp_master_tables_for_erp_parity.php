<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['sites', 'customers', 'suppliers', 'categories', 'units', 'products', 'warehouses', 'inventory_stocks'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->foreignId('company_id')->nullable()->after('tenant_id')->constrained('companies')->nullOnDelete();
                $table->index(['tenant_id', 'company_id'], "{$tableName}_tenant_company_idx");
            });
        }

        Schema::table('sites', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('manager_id')->constrained('customers')->nullOnDelete();
            $table->string('nearby_store', 100)->nullable()->after('location');
            $table->string('type', 50)->nullable()->after('estimated_budget');
            $table->string('work_type', 100)->nullable()->after('type');
            $table->text('address')->nullable()->after('work_type');
            $table->string('city', 100)->nullable()->after('address');
            $table->string('state', 100)->nullable()->after('city');
            $table->string('zip_code', 30)->nullable()->after('state');
            $table->string('country', 100)->nullable()->after('zip_code');
            $table->string('contact_person', 191)->nullable()->after('country');
            $table->string('contact_email', 191)->nullable()->after('contact_person');
            $table->string('contact_phone', 50)->nullable()->after('contact_email');
        });

        Schema::create('site_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['site_id', 'user_id']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('address');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->string('slug', 191)->nullable()->after('name');
            $table->string('supplier_type', 100)->default('General Supplier')->after('slug');
            $table->string('gst_no', 100)->nullable()->after('tax_number');
            $table->string('tin_number', 100)->nullable()->after('gst_no');
            $table->text('description')->nullable()->after('address');
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->foreignId('manager_id')->nullable()->after('site_id')->constrained('users')->nullOnDelete();
            $table->string('phone', 50)->nullable()->after('location');
            $table->string('email', 191)->nullable()->after('phone');
            $table->text('address')->nullable()->after('email');
            $table->boolean('is_island')->default(false)->after('address');
            $table->foreignId('created_by')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('item_type', 50)->default('product')->after('name');
            $table->tinyInteger('is_product')->default(1)->after('item_type')->index();
            $table->string('purchase_unit', 50)->nullable()->after('unit_id');
            $table->decimal('conversion_rate', 15, 4)->default(1.0000)->after('purchase_unit');
            $table->string('store', 50)->default('both')->after('conversion_rate');
            $table->foreignId('store_manager_id')->nullable()->after('store')->constrained('users')->nullOnDelete();
            $table->integer('low_stock_threshold')->default(0)->after('reorder_level');
            $table->json('store_stock_settings')->nullable()->after('low_stock_threshold');
            $table->decimal('available_qty', 15, 3)->default(0.000)->after('store_stock_settings');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('image_path', 255);
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('product_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('quantity', 15, 3)->default(0.000);
            $table->string('unit_type', 50)->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_materials');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('site_user');

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('store_manager_id');
            $table->dropColumn([
                'item_type', 'is_product', 'purchase_unit', 'conversion_rate',
                'store', 'low_stock_threshold', 'store_stock_settings', 'available_qty',
            ]);
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['phone', 'email', 'address', 'is_island']);
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn(['slug', 'supplier_type', 'gst_no', 'tin_number', 'description']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('notes');
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn([
                'nearby_store', 'type', 'work_type', 'address', 'city',
                'state', 'zip_code', 'country', 'contact_person', 'contact_email', 'contact_phone',
            ]);
        });

        foreach (['inventory_stocks', 'warehouses', 'products', 'units', 'categories', 'suppliers', 'customers', 'sites'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex("{$tableName}_tenant_company_idx");
                $table->dropConstrainedForeignId('company_id');
            });
        }
    }
};
