<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['purchases', 'orders', 'expenses'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->string('base_currency_code', 10)->nullable()->after('exchange_rate');
                $table->decimal('base_currency_amount', 15, 2)->nullable()->after('base_currency_code');
                $table->index(['tenant_id', 'company_id', 'base_currency_code'], "{$tableName}_base_currency_idx");
            });
        }
    }

    public function down(): void
    {
        foreach (['purchases', 'orders', 'expenses'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropIndex("{$tableName}_base_currency_idx");
                $table->dropColumn(['base_currency_code', 'base_currency_amount']);
            });
        }
    }
};
