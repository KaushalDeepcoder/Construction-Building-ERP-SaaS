<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->foreignId('cash_in_hand_id')->nullable()->after('bank_account_id')->constrained('cash_in_hands')->nullOnDelete();
        });

        Schema::table('cash_in_hand_transactions', function (Blueprint $table): void {
            $table->string('entry_type', 30)->default('adjustment')->after('type');
            $table->foreignId('expense_id')->nullable()->after('finance_payment_id')->constrained('expenses')->nullOnDelete();
            $table->index(['cash_in_hand_id', 'transaction_date']);
        });

        DB::table('cash_in_hand_transactions')->whereNotNull('finance_payment_id')->where('type', 'in')->update(['entry_type' => 'customer_receipt']);
        DB::table('cash_in_hand_transactions')->whereNotNull('finance_payment_id')->where('type', 'out')->update(['entry_type' => 'supplier_payment']);
        DB::table('cash_in_hand_transactions')->whereNull('finance_payment_id')->where('type', 'in')->update(['entry_type' => 'allocation']);
    }

    public function down(): void
    {
        Schema::table('cash_in_hand_transactions', function (Blueprint $table): void {
            $table->dropIndex(['cash_in_hand_id', 'transaction_date']);
            $table->dropConstrainedForeignId('expense_id');
            $table->dropColumn('entry_type');
        });

        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cash_in_hand_id');
        });
    }
};
