<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table) {
                if (! Schema::hasColumn('purchases', 'company_id')) {
                    $table->foreignId('company_id')->nullable()->after('tenant_id')->constrained('companies')->nullOnDelete();
                }
                if (! Schema::hasColumn('purchases', 'generated_order_id')) {
                    $table->foreignId('generated_order_id')->nullable()->after('site_id')->constrained('orders')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'currency')) {
                    $table->string('currency', 10)->default('USD')->after('grand_total');
                }
                if (! Schema::hasColumn('orders', 'exchange_rate')) {
                    $table->decimal('exchange_rate', 15, 6)->default(1.000000)->after('currency');
                }
            });
        }

        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (! Schema::hasColumn('expenses', 'company_id')) {
                    $table->foreignId('company_id')->nullable()->after('tenant_id')->constrained('companies')->nullOnDelete();
                }
                if (! Schema::hasColumn('expenses', 'currency')) {
                    $table->string('currency', 10)->default('USD')->after('amount');
                }
                if (! Schema::hasColumn('expenses', 'exchange_rate')) {
                    $table->decimal('exchange_rate', 15, 6)->default(1.000000)->after('currency');
                }
                if (! Schema::hasColumn('expenses', 'default_amount')) {
                    $table->decimal('default_amount', 15, 2)->default(0.00)->after('exchange_rate');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                foreach (['default_amount', 'exchange_rate', 'currency', 'company_id'] as $col) {
                    if (Schema::hasColumn('expenses', $col)) {
                        if ($col === 'company_id') {
                            $table->dropConstrainedForeignId('company_id');
                        } else {
                            $table->dropColumn($col);
                        }
                    }
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                foreach (['exchange_rate', 'currency'] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('purchases')) {
            Schema::table('purchases', function (Blueprint $table) {
                if (Schema::hasColumn('purchases', 'generated_order_id')) {
                    $table->dropConstrainedForeignId('generated_order_id');
                }
            });
        }
    }
};
