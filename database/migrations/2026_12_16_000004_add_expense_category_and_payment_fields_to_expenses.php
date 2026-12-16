<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (! Schema::hasColumn('expenses', 'expense_category_id')) {
                    $table->foreignId('expense_category_id')->nullable()->after('bank_account_id')->constrained('expense_categories')->nullOnDelete();
                }
                if (! Schema::hasColumn('expenses', 'payment_method')) {
                    $table->string('payment_method', 50)->default('cash')->after('default_amount');
                }
                if (! Schema::hasColumn('expenses', 'reference')) {
                    $table->string('reference', 100)->nullable()->after('payment_method');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'expense_category_id')) {
                    $table->dropConstrainedForeignId('expense_category_id');
                }
                foreach (['reference', 'payment_method'] as $col) {
                    if (Schema::hasColumn('expenses', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
