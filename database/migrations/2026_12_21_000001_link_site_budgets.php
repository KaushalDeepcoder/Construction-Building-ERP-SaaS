<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->decimal('budget_exchange_rate', 18, 8)->default(1)->after('budget_currency_code');
            $table->decimal('budget_base_amount', 15, 2)->default(0)->after('budget_exchange_rate');
        });

        Schema::table('site_budgets', function (Blueprint $table) {
            $table->string('head_type', 20)->default('expense')->after('site_id');
            $table->foreignId('expense_category_id')->nullable()->after('head_type')->constrained('expense_categories')->nullOnDelete();
        });

        $this->backfillSiteBudgetBase();
        $this->backfillCostHeadCategories();
    }

    public function down(): void
    {
        Schema::table('site_budgets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('expense_category_id');
            $table->dropColumn('head_type');
        });

        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['budget_exchange_rate', 'budget_base_amount']);
        });
    }

    /**
     * The rate in force when existing budgets were entered is unknown, and reports have always used
     * the budget figure as-is, so existing sites keep that value (rate 1) instead of today's rate.
     */
    private function backfillSiteBudgetBase(): void
    {
        DB::table('sites')->update([
            'budget_exchange_rate' => 1,
            'budget_base_amount' => DB::raw('estimated_budget'),
        ]);
    }

    private function backfillCostHeadCategories(): void
    {
        DB::table('site_budgets')->orderBy('id')->each(function (object $budget): void {
            $categoryId = DB::table('expense_categories')
                ->where('tenant_id', $budget->tenant_id)
                ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $budget->company_id))
                ->where('name', $budget->cost_head)
                ->value('id');

            if ($categoryId) {
                DB::table('site_budgets')->where('id', $budget->id)->update(['expense_category_id' => $categoryId]);
            }
        });
    }
};
