<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table): void {
            if (! Schema::hasColumn('sales_invoices', 'invoice_amount')) {
                $table->decimal('invoice_amount', 15, 2)->nullable()->after('invoice_date');
            }
        });

        Schema::table('sales_invoice_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('sales_invoice_items', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('product_id');
            }
            if (! Schema::hasColumn('sales_invoice_items', 'line_subtotal')) {
                $table->decimal('line_subtotal', 15, 2)->default(0.00)->after('discount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_invoice_items', function (Blueprint $table): void {
            if (Schema::hasColumn('sales_invoice_items', 'line_subtotal')) {
                $table->dropColumn('line_subtotal');
            }
            if (Schema::hasColumn('sales_invoice_items', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
        });

        Schema::table('sales_invoices', function (Blueprint $table): void {
            if (Schema::hasColumn('sales_invoices', 'invoice_amount')) {
                $table->dropColumn('invoice_amount');
            }
        });
    }
};
