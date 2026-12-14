<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['accounts', 'bank_accounts', 'expenses', 'erp_payments', 'site_budgets'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->foreignId('company_id')->nullable()->after('tenant_id')->constrained('companies')->nullOnDelete();
                $table->index(['tenant_id', 'company_id'], "{$tableName}_tenant_company_idx");
            });
        }

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->string('branch', 191)->nullable()->after('account_number');
            $table->string('swift_code', 50)->nullable()->after('branch');
            $table->string('branch_code', 50)->nullable()->after('swift_code');
            $table->string('payment_type', 50)->nullable()->after('branch_code');
            $table->date('opening_balance_date')->nullable()->after('opening_balance');
            $table->boolean('is_default')->default(false)->after('opening_balance_date');
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('name', 191);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('name', 100);
            $table->decimal('rate', 8, 4)->default(0.0000);
            $table->string('applied_on', 50)->default('both');
            $table->string('condition', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('document_number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('document_type', 60);
            $table->string('prefix', 20);
            $table->string('financial_year', 10);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'document_type', 'financial_year'], 'doc_seq_unique');
        });

        Schema::create('cash_in_hands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->decimal('current_balance', 15, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'user_id', 'site_id'], 'cih_holder_unique');
        });

        Schema::create('cash_in_hand_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('cash_in_hand_id')->constrained('cash_in_hands')->cascadeOnDelete();
            $table->enum('type', ['in', 'out']);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->date('transaction_date');
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->unsignedBigInteger('finance_payment_id')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('finance_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('kind', 40)->index(); // customer_receipt, supplier_payment, expense_payment
            $table->string('number', 60);
            $table->date('payment_date');
            $table->string('method', 30)->default('bank'); // bank, cheque, phone, cash
            $table->string('status', 30)->default('draft')->index(); // draft, confirmed
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('sales_invoice_id')->nullable()->constrained('sales_invoices')->nullOnDelete();
            $table->foreignId('product_purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->foreignId('cash_in_hand_id')->nullable()->constrained('cash_in_hands')->nullOnDelete();
            $table->string('payee_name', 191)->nullable();
            $table->string('reference', 191)->nullable();
            $table->decimal('amount', 15, 2);
            $table->decimal('withholding_vat_rate', 5, 2)->default(0.00);
            $table->decimal('withholding_vat_amount', 15, 2)->default(0.00);
            $table->string('withholding_vat_status', 20)->default('unpaid');
            $table->date('withholding_vat_paid_on')->nullable();
            $table->foreignId('withholding_vat_bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->decimal('withholding_tax_rate', 5, 2)->default(0.00);
            $table->decimal('withholding_tax_amount', 15, 2)->default(0.00);
            $table->string('withholding_tax_status', 20)->default('unpaid');
            $table->date('withholding_tax_paid_on')->nullable();
            $table->foreignId('withholding_tax_bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'number']);
            $table->index(['tenant_id', 'company_id', 'kind', 'status']);
        });

        Schema::create('finance_payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('finance_payment_id')->constrained('finance_payments')->cascadeOnDelete();
            $table->string('description', 255);
            $table->decimal('quantity', 15, 3)->default(1.000);
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->decimal('amount', 15, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('finance_payment_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('finance_payment_id')->constrained('finance_payments')->cascadeOnDelete();
            $table->text('note');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('bank_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->cascadeOnDelete();
            $table->string('number', 60);
            $table->date('period_from');
            $table->date('period_to');
            $table->decimal('opening_balance', 15, 2)->default(0.00);
            $table->decimal('total_credit', 15, 2)->default(0.00);
            $table->decimal('total_debit', 15, 2)->default(0.00);
            $table->decimal('closing_balance', 15, 2)->default(0.00);
            $table->string('status', 30)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'number']);
        });

        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('bank_statement_id')->constrained('bank_statements')->cascadeOnDelete();
            $table->date('txn_date');
            $table->string('description', 255);
            $table->decimal('debit', 15, 2)->default(0.00);
            $table->decimal('credit', 15, 2)->default(0.00);
            $table->boolean('is_service_charge')->default(false);
            $table->string('source_type', 191)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamps();
        });

        Schema::create('gl_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('code', 30);
            $table->string('name', 191);
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'expense']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'code'], 'gl_acct_company_code_uq');
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->date('entry_date');
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->string('description', 255)->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'source_type', 'source_id'], 'je_source_unique');
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('gl_account_id')->constrained('gl_accounts')->restrictOnDelete();
            $table->string('line_type', 40);
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->decimal('debit', 15, 2)->default(0.00);
            $table->decimal('credit', 15, 2)->default(0.00);
            $table->string('memo', 255)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'company_id', 'line_type'], 'jl_scope_type_idx');
        });

        Schema::create('credit_debit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->enum('note_kind', ['credit', 'debit']);
            $table->enum('transaction_type', ['sales_credit', 'sales_debit', 'purchase_credit', 'purchase_debit']);
            $table->string('document_number', 60);
            $table->string('financial_year', 10);
            $table->date('note_date');
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('sales_invoice_id')->nullable()->constrained('sales_invoices')->nullOnDelete();
            $table->foreignId('product_purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
            $table->string('reason_code', 60)->nullable();
            $table->string('settlement_method', 40)->default('adjust_balance');
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('status', 30)->default('pending')->index();
            $table->boolean('stock_movement_confirmed')->default(false);
            $table->boolean('stock_posted')->default(false);
            $table->boolean('is_reversal')->default(false);
            $table->unsignedBigInteger('reversal_of_id')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('total_discount', 15, 2)->default(0.00);
            $table->decimal('total_tax', 15, 2)->default(0.00);
            $table->decimal('additional_charges', 15, 2)->default(0.00);
            $table->decimal('adjustment_amount', 15, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'document_number']);
        });

        Schema::create('credit_debit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('credit_debit_note_id')->constrained('credit_debit_notes')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('description', 255);
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->decimal('discount', 15, 2)->default(0.00);
            $table->decimal('tax_percent', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 15, 2)->default(0.00);
            $table->decimal('line_total', 15, 2)->default(0.00);
            $table->boolean('affects_stock')->default(false);
            $table->string('stock_condition', 30)->default('good');
            $table->string('stock_location', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('credit_debit_note_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('credit_debit_note_id')->constrained('credit_debit_notes')->cascadeOnDelete();
            $table->string('action', 60);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('party_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('party_type', 20); // customer, supplier
            $table->unsignedBigInteger('party_id');
            $table->foreignId('credit_debit_note_id')->nullable()->constrained('credit_debit_notes')->nullOnDelete();
            $table->string('entry_code', 30);
            $table->date('entry_date');
            $table->decimal('debit', 15, 2)->default(0.00);
            $table->decimal('credit', 15, 2)->default(0.00);
            $table->string('reference', 191)->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('kind', 30)->default('receipt'); // receipt, refund
            $table->string('source_type', 60); // sales_invoice, order, product_purchase
            $table->unsignedBigInteger('source_id');
            $table->foreignId('finance_payment_id')->nullable()->constrained('finance_payments')->nullOnDelete();
            $table->foreignId('credit_debit_note_id')->nullable()->constrained('credit_debit_notes')->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('settled_on');
            $table->timestamps();

            $table->index(['source_type', 'source_id'], 'inv_settle_src_idx');
        });

        Schema::create('company_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('asset_code', 60);
            $table->string('name', 191);
            $table->string('category', 100)->nullable();
            $table->date('purchase_date');
            $table->decimal('purchase_value', 15, 2);
            $table->string('funding_method', 30)->default('bank'); // bank, supplier, capital, opening
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->timestamp('funded_at')->nullable();
            $table->unsignedBigInteger('funding_journal_entry_id')->nullable();
            $table->decimal('current_value', 15, 2);
            $table->string('depreciation_method', 30)->default('straight_line');
            $table->unsignedInteger('useful_life_months')->default(60);
            $table->decimal('residual_value', 15, 2)->default(0.00);
            $table->date('depreciation_start_date')->nullable();
            $table->date('last_depreciated_on')->nullable();
            $table->decimal('accumulated_depreciation', 15, 2)->default(0.00);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->string('status', 30)->default('active')->index();
            $table->timestamp('disposed_at')->nullable();
            $table->decimal('book_value_at_disposal', 15, 2)->nullable();
            $table->decimal('disposal_proceeds', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'company_id', 'asset_code'], 'company_asset_code_uq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_assets');
        Schema::dropIfExists('invoice_settlements');
        Schema::dropIfExists('party_ledger_entries');
        Schema::dropIfExists('credit_debit_note_audits');
        Schema::dropIfExists('credit_debit_note_items');
        Schema::dropIfExists('credit_debit_notes');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('gl_accounts');
        Schema::dropIfExists('bank_statement_lines');
        Schema::dropIfExists('bank_statements');
        Schema::dropIfExists('finance_payment_notes');
        Schema::dropIfExists('finance_payment_items');
        Schema::dropIfExists('finance_payments');
        Schema::dropIfExists('cash_in_hand_transactions');
        Schema::dropIfExists('cash_in_hands');
        Schema::dropIfExists('document_number_sequences');
        Schema::dropIfExists('taxes');
        Schema::dropIfExists('expense_categories');

        Schema::table('bank_accounts', function (Blueprint $table) {
            $table->dropColumn(['branch', 'swift_code', 'branch_code', 'payment_type', 'opening_balance_date', 'is_default']);
        });

        foreach (['site_budgets', 'erp_payments', 'expenses', 'bank_accounts', 'accounts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex("{$tableName}_tenant_company_idx");
                $table->dropConstrainedForeignId('company_id');
            });
        }
    }
};
