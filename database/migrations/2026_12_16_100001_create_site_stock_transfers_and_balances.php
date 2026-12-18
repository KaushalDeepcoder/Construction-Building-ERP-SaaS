<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->string('idempotency_key', 191)->nullable()->unique('stock_movements_idempotency_key_uq');
        });

        Schema::create('site_stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('location', 100)->default('main');
            $table->decimal('quantity', 15, 3)->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'company_id', 'site_id', 'product_id', 'location'], 'site_stock_identity_uq');
            $table->index(['tenant_id', 'company_id', 'site_id']);
        });

        Schema::create('site_stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('reference_no', 60);
            $table->foreignId('from_site_id')->constrained('sites')->restrictOnDelete();
            $table->foreignId('to_site_id')->constrained('sites')->restrictOnDelete();
            $table->date('transfer_date');
            $table->date('expected_delivery_date')->nullable();
            $table->string('status', 30)->default('pending_approval')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('dispatched_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'reference_no'], 'site_stock_transfer_company_ref_uq');
            $table->index(['tenant_id', 'company_id', 'status', 'transfer_date'], 'site_stock_transfer_scope_status_idx');
        });

        Schema::create('site_stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_stock_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('location', 100)->default('main');
            $table->decimal('quantity', 15, 3);
            $table->decimal('received_quantity', 15, 3)->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'company_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_stock_transfer_items');
        Schema::dropIfExists('site_stock_transfers');
        Schema::dropIfExists('site_stock_balances');
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropUnique('stock_movements_idempotency_key_uq');
            $table->dropColumn('idempotency_key');
        });
    }
};
