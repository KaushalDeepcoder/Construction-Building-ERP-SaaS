<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('currencies')) {
            Schema::create('currencies', function (Blueprint $table) {
                $table->id();
                $table->string('code', 10)->unique();
                $table->string('name', 80);
                $table->string('symbol', 16);
                $table->unsignedTinyInteger('decimal_places')->default(2);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('company_currencies')) {
            Schema::create('company_currencies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('currency_id')->constrained('currencies')->cascadeOnDelete();
                $table->decimal('exchange_rate', 18, 6)->default(1.000000);
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'currency_id'], 'company_currency_unique');
                $table->index(['tenant_id', 'company_id', 'is_active'], 'company_currencies_scope_idx');
            });
        }

        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'default_currency_code')) {
                $table->string('default_currency_code', 10)->nullable()->after('vat_percent');
            }
            if (! Schema::hasColumn('companies', 'timezone')) {
                $table->string('timezone', 64)->default('UTC')->after('default_currency_code');
            }
            if (! Schema::hasColumn('companies', 'date_format')) {
                $table->string('date_format', 20)->default('Y-m-d')->after('timezone');
            }
            if (! Schema::hasColumn('companies', 'quotation_api_sites')) {
                $table->boolean('quotation_api_sites')->default(false)->after('is_default');
            }
        });

        Schema::table('sites', function (Blueprint $table) {
            if (! Schema::hasColumn('sites', 'expected_delivery_date')) {
                $table->date('expected_delivery_date')->nullable()->after('expected_end_date');
            }
            if (! Schema::hasColumn('sites', 'budget_currency_code')) {
                $table->string('budget_currency_code', 10)->nullable()->after('estimated_budget');
            }
        });

        if (Schema::hasTable('site_budgets') && ! Schema::hasColumn('site_budgets', 'currency_code')) {
            Schema::table('site_budgets', function (Blueprint $table) {
                $table->string('currency_code', 10)->nullable()->after('allocated_amount');
            });
        }

        if (! Schema::hasTable('site_customer')) {
            Schema::create('site_customer', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['site_id', 'customer_id'], 'site_customer_unique');
                $table->index(['tenant_id', 'company_id'], 'site_customer_scope_idx');
            });
        }

        $this->seedMasterCurrencies();
    }

    public function down(): void
    {
        Schema::dropIfExists('site_customer');

        if (Schema::hasTable('site_budgets') && Schema::hasColumn('site_budgets', 'currency_code')) {
            Schema::table('site_budgets', function (Blueprint $table) {
                $table->dropColumn('currency_code');
            });
        }

        Schema::table('sites', function (Blueprint $table) {
            foreach (['budget_currency_code', 'expected_delivery_date'] as $col) {
                if (Schema::hasColumn('sites', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('companies', function (Blueprint $table) {
            foreach (['quotation_api_sites', 'date_format', 'timezone', 'default_currency_code'] as $col) {
                if (Schema::hasColumn('companies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('company_currencies');
        Schema::dropIfExists('currencies');
    }

    private function seedMasterCurrencies(): void
    {
        $now = now();
        $currencies = [
            ['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'decimal_places' => 2],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'decimal_places' => 2],
            ['code' => 'AED', 'name' => 'UAE Dirham', 'symbol' => 'د.إ', 'decimal_places' => 2],
            ['code' => 'GBP', 'name' => 'British Pound', 'symbol' => '£', 'decimal_places' => 2],
            ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'decimal_places' => 2],
            ['code' => 'SAR', 'name' => 'Saudi Riyal', 'symbol' => '﷼', 'decimal_places' => 2],
            ['code' => 'QAR', 'name' => 'Qatari Riyal', 'symbol' => 'ر.ق', 'decimal_places' => 2],
            ['code' => 'OMR', 'name' => 'Omani Rial', 'symbol' => 'ر.ع.', 'decimal_places' => 3],
            ['code' => 'KWD', 'name' => 'Kuwaiti Dinar', 'symbol' => 'د.ك', 'decimal_places' => 3],
            ['code' => 'BHD', 'name' => 'Bahraini Dinar', 'symbol' => '.د.ب', 'decimal_places' => 3],
            ['code' => 'SCR', 'name' => 'Seychellois Rupee', 'symbol' => 'SR', 'decimal_places' => 2],
            ['code' => 'FC', 'name' => 'Franc', 'symbol' => 'FC', 'decimal_places' => 2],
            ['code' => 'CAD', 'name' => 'Canadian Dollar', 'symbol' => 'C$', 'decimal_places' => 2],
            ['code' => 'AUD', 'name' => 'Australian Dollar', 'symbol' => 'A$', 'decimal_places' => 2],
            ['code' => 'SGD', 'name' => 'Singapore Dollar', 'symbol' => 'S$', 'decimal_places' => 2],
            ['code' => 'JPY', 'name' => 'Japanese Yen', 'symbol' => '¥', 'decimal_places' => 0],
            ['code' => 'CHF', 'name' => 'Swiss Franc', 'symbol' => 'CHF', 'decimal_places' => 2],
            ['code' => 'ZAR', 'name' => 'South African Rand', 'symbol' => 'R', 'decimal_places' => 2],
            ['code' => 'KES', 'name' => 'Kenyan Shilling', 'symbol' => 'KSh', 'decimal_places' => 2],
            ['code' => 'NGN', 'name' => 'Nigerian Naira', 'symbol' => '₦', 'decimal_places' => 2],
        ];

        foreach ($currencies as $row) {
            DB::table('currencies')->updateOrInsert(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'symbol' => $row['symbol'],
                    'decimal_places' => $row['decimal_places'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
};
