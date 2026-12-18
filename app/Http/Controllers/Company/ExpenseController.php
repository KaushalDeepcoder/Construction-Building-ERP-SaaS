<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Concerns\InteractsWithSiteAccess;
use App\Http\Controllers\Concerns\ValidatesCompanyRecords;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\CashInHand;
use App\Models\CompanyCurrency;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Services\CompanyContext;
use App\Services\CurrencyService;
use App\Services\Erp\ExpenseService;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    use InteractsWithSiteAccess, ValidatesCompanyRecords;

    public function index(Request $request, CompanyContext $companyContext, CurrencyService $currencyService): View
    {
        $query = Expense::query()->with(['site', 'bankAccount', 'expenseCategory', 'employee']);
        $this->scopeToAccessibleSites($query, 'site_id', true);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('expense_category_id')) {
            $query->where('expense_category_id', $categoryId);
        }

        if ($siteId = $request->input('site_id')) {
            $query->where('site_id', $siteId);
        }

        if ($currency = strtoupper(trim((string) $request->input('currency')))) {
            $query->where('currency', $currency);
        }

        $expenses = $query->latest('id')->paginate(15)->withQueryString();
        $sites = $this->accessibleSites();
        $expenseCategories = ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get();
        $accounts = Account::query()->where('type', 'expense')->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);

        return view('company.expenses.index', compact(
            'expenses',
            'sites',
            'expenseCategories',
            'accounts',
            'bankAccounts',
            'enabledCurrencies',
            'defaultCurrencyCode'
        ));
    }

    public function create(CompanyContext $companyContext, CurrencyService $currencyService): View
    {
        $sites = $this->accessibleSites();
        $employees = $this->companyUsers();
        $expenseCategories = ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get();
        $cashInHandHolders = $this->accessibleCashHolders();
        $products = Product::query()->where('is_active', true)->orderBy('name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);

        return view('company.expenses.create', compact(
            'sites',
            'employees',
            'expenseCategories',
            'bankAccounts',
            'cashInHandHolders',
            'products',
            'enabledCurrencies',
            'defaultCurrencyCode'
        ));
    }

    public function store(
        Request $request,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService,
        ExpenseService $expenses
    ): RedirectResponse {
        $tenantId = $context->getTenantId();
        $company = $companyContext->getCompany();
        abort_unless($company, 403);
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $allowedCodes = $enabledCurrencies->map(fn ($cc) => $cc->currency?->code)->filter()->values()->all();
        if (empty($allowedCodes)) {
            $allowedCodes = [$defaultCurrencyCode];
        }

        $validated = $request->validate([
            'user_id' => ['nullable', $this->companyMemberExists()],
            'site_id' => ['nullable', $this->companyExists('sites')],
            'account_id' => ['nullable', $this->companyExists('accounts')],
            'bank_account_id' => ['nullable', $this->companyExists('bank_accounts')],
            'cash_in_hand_id' => ['nullable', 'required_if:payment_method,cash_in_hand', $this->companyExists('cash_in_hands')],
            'expense_category_id' => ['nullable', Rule::exists('expense_categories', 'id')->where('tenant_id', $tenantId)],
            'category' => ['required_without:expense_category_id', 'nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:191'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10', Rule::in($allowedCodes)],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'payment_method' => ['required', Rule::in(ExpenseService::METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['nullable', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.product_name' => ['nullable', 'string', 'max:255'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0'],
            'note_lines' => ['nullable', 'array'],
            'note_lines.*' => ['nullable', 'string', 'max:500'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:5120'],
        ]);

        $this->assertSiteSelectable(isset($validated['site_id']) ? (int) $validated['site_id'] : null, true);

        if (! empty($validated['expense_category_id'])) {
            $cat = ExpenseCategory::query()->find($validated['expense_category_id']);
            $validated['category'] = $cat?->name ?? ($validated['category'] ?? 'General');
        }

        [$items, $productsTotal] = $this->normalizeItems($validated['items'] ?? []);
        $amount = $productsTotal > 0 ? $productsTotal : round((float) ($validated['amount'] ?? 0), 2);
        if ($amount <= 0) {
            return back()->withInput()->withErrors(['amount' => 'Amount or product items total must be greater than 0.']);
        }

        $noteLines = array_values(array_filter(array_map(
            fn ($line) => trim((string) $line),
            $validated['note_lines'] ?? []
        ), fn ($line) => $line !== ''));

        $attachments = [];
        foreach ($request->file('attachments', []) as $file) {
            if ($file && $file->isValid()) {
                $path = $file->store('expenses', 'public');
                $attachments[] = ['name' => $file->getClientOriginalName(), 'path' => $path];
            }
        }

        $paymentMethod = (string) ($validated['payment_method'] ?? 'cash');

        $currency = strtoupper(trim((string) ($validated['currency'] ?? $defaultCurrencyCode))) ?: $defaultCurrencyCode;
        $exchangeRate = $currencyService->transactionRateFor($company, $currency, isset($validated['exchange_rate']) ? (float) $validated['exchange_rate'] : null);

        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = ! empty($items)
                ? ($items[0]['product_name'] ?: ($validated['category'] ?? 'Expense'))
                : ($validated['category'] ?? 'Expense');
        }

        $validated['company_id'] = $company?->id;
        $validated['title'] = $title;
        $validated['amount'] = $amount;
        $validated['currency'] = $currency;
        $validated['exchange_rate'] = $exchangeRate;
        $validated['default_amount'] = round($amount * $exchangeRate, 2);
        $validated['base_currency_code'] = $company->default_currency_code;
        $validated['base_currency_amount'] = $validated['default_amount'];
        $validated['payment_method'] = $paymentMethod;
        $validated['items'] = $items ?: null;
        $validated['note_lines'] = $noteLines ?: null;
        $validated['notes'] = ! empty($noteLines) ? implode("\n", $noteLines) : ($validated['notes'] ?? null);
        $validated['attachments'] = $attachments ?: null;

        $this->assertHolderSelectable($validated);
        $expenses->create($validated, $request->user()?->id);

        return redirect()->route('company.expenses.index')->with('status', 'Expense recorded.');
    }

    public function edit(Expense $expense, CompanyContext $companyContext, CurrencyService $currencyService): View
    {
        $this->abortUnlessSiteAccessible($expense->site_id);
        $sites = $this->accessibleSites();
        $employees = $this->companyUsers();
        $expenseCategories = ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get();
        $bankAccounts = BankAccount::query()->where('is_active', true)->orderBy('bank_name')->get();
        $cashInHandHolders = $this->accessibleCashHolders();
        $products = Product::query()->where('is_active', true)->orderBy('name')->get();
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);

        return view('company.expenses.edit', compact(
            'expense',
            'sites',
            'employees',
            'expenseCategories',
            'bankAccounts',
            'cashInHandHolders',
            'products',
            'enabledCurrencies',
            'defaultCurrencyCode'
        ));
    }

    public function update(
        Request $request,
        Expense $expense,
        TenantContext $context,
        CompanyContext $companyContext,
        CurrencyService $currencyService,
        ExpenseService $expenses
    ): RedirectResponse {
        $this->abortUnlessSiteAccessible($expense->site_id);
        $tenantId = $context->getTenantId();
        $company = $companyContext->getCompany();
        abort_unless($company, 403);
        [$enabledCurrencies, $defaultCurrencyCode] = $this->currencyContext($companyContext, $currencyService);
        $allowedCodes = $enabledCurrencies->map(fn ($cc) => $cc->currency?->code)->filter()->values()->all();
        if (empty($allowedCodes)) {
            $allowedCodes = [$defaultCurrencyCode];
        }

        $validated = $request->validate([
            'user_id' => ['nullable', $this->companyMemberExists()],
            'site_id' => ['nullable', $this->companyExists('sites')],
            'bank_account_id' => ['nullable', $this->companyExists('bank_accounts')],
            'cash_in_hand_id' => ['nullable', 'required_if:payment_method,cash_in_hand', $this->companyExists('cash_in_hands')],
            'expense_category_id' => ['nullable', Rule::exists('expense_categories', 'id')->where('tenant_id', $tenantId)],
            'category' => ['required_without:expense_category_id', 'nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:191'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10', Rule::in($allowedCodes)],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'payment_method' => ['required', Rule::in(ExpenseService::METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['nullable', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'items.*.product_name' => ['nullable', 'string', 'max:255'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.rate' => ['nullable', 'numeric', 'min:0'],
            'note_lines' => ['nullable', 'array'],
            'note_lines.*' => ['nullable', 'string', 'max:500'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['file', 'max:5120'],
        ]);

        $this->assertSiteSelectable(isset($validated['site_id']) ? (int) $validated['site_id'] : null, true);

        if (! empty($validated['expense_category_id'])) {
            $cat = ExpenseCategory::query()->find($validated['expense_category_id']);
            $validated['category'] = $cat?->name ?? ($validated['category'] ?? $expense->category);
        }

        [$items, $productsTotal] = $this->normalizeItems($validated['items'] ?? []);
        $amount = $productsTotal > 0 ? $productsTotal : round((float) ($validated['amount'] ?? 0), 2);
        if ($amount <= 0) {
            return back()->withInput()->withErrors(['amount' => 'Amount or product items total must be greater than 0.']);
        }

        $noteLines = array_values(array_filter(array_map(
            fn ($line) => trim((string) $line),
            $validated['note_lines'] ?? []
        ), fn ($line) => $line !== ''));

        $attachments = is_array($expense->attachments) ? $expense->attachments : [];
        foreach ($request->file('attachments', []) as $file) {
            if ($file && $file->isValid()) {
                $path = $file->store('expenses', 'public');
                $attachments[] = ['name' => $file->getClientOriginalName(), 'path' => $path];
            }
        }

        $paymentMethod = (string) ($validated['payment_method'] ?? 'cash');

        $currency = strtoupper(trim((string) $validated['currency']));
        $exchangeRate = $currencyService->transactionRateFor($company, $currency, isset($validated['exchange_rate']) ? (float) $validated['exchange_rate'] : null);
        $newDefaultAmount = round($amount * $exchangeRate, 2);

        $title = trim((string) ($validated['title'] ?? ''));
        if ($title === '') {
            $title = ! empty($items)
                ? ($items[0]['product_name'] ?: ($validated['category'] ?? $expense->title))
                : ($validated['category'] ?? $expense->title);
        }

        $this->assertHolderSelectable($validated);
        $expenses->update($expense, [
            'user_id' => $validated['user_id'] ?? null,
            'site_id' => $validated['site_id'] ?? null,
            'bank_account_id' => $validated['bank_account_id'] ?? null,
            'cash_in_hand_id' => $validated['cash_in_hand_id'] ?? null,
            'expense_category_id' => $validated['expense_category_id'] ?? null,
            'category' => $validated['category'],
            'title' => $title,
            'amount' => $amount,
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
            'default_amount' => $newDefaultAmount,
            'base_currency_code' => $company->default_currency_code,
            'base_currency_amount' => $newDefaultAmount,
            'payment_method' => $paymentMethod,
            'reference' => $validated['reference'] ?? null,
            'expense_date' => $validated['expense_date'],
            'items' => $items ?: null,
            'note_lines' => $noteLines ?: null,
            'notes' => ! empty($noteLines) ? implode("\n", $noteLines) : ($validated['notes'] ?? null),
            'attachments' => $attachments ?: null,
        ], $request->user()?->id);

        return redirect()->route('company.expenses.index')->with('status', 'Expense updated.');
    }

    public function destroy(Request $request, Expense $expense, ExpenseService $expenses): RedirectResponse
    {
        $this->abortUnlessSiteAccessible($expense->site_id);
        $expenses->delete($expense, $request->user()?->id);

        return back()->with('status', 'Expense deleted.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function assertHolderSelectable(array $validated): void
    {
        if (($validated['payment_method'] ?? null) !== 'cash_in_hand' || empty($validated['cash_in_hand_id'])) {
            return;
        }

        $holderSiteId = CashInHand::query()->whereKey($validated['cash_in_hand_id'])->value('site_id');
        if (! $this->siteAccess()->canAccessSiteId(request()->user(), $holderSiteId ? (int) $holderSiteId : null, $this->activeCompany(), true)) {
            throw ValidationException::withMessages(['cash_in_hand_id' => 'You cannot spend from this cash holder.']);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array{0: list<array<string, mixed>>, 1: float}
     */
    private function normalizeItems(array $rawItems): array
    {
        $items = [];
        $total = 0.0;

        foreach ($rawItems as $row) {
            $name = trim((string) ($row['product_name'] ?? ''));
            $productId = ! empty($row['product_id']) ? (int) $row['product_id'] : null;
            if ($name === '' && $productId) {
                $name = (string) (Product::query()->whereKey($productId)->value('name') ?? '');
            }
            $qty = (float) ($row['qty'] ?? 0);
            $rate = (float) ($row['rate'] ?? 0);
            $lineAmount = round($qty * $rate, 2);

            if ($name === '' && $lineAmount <= 0) {
                continue;
            }

            $total += $lineAmount;
            $items[] = [
                'product_id' => $productId,
                'product_name' => $name,
                'qty' => $qty,
                'rate' => $rate,
                'amount' => $lineAmount,
            ];
        }

        return [$items, round($total, 2)];
    }

    /**
     * @return array{0: Collection<int, CompanyCurrency>, 1: string}
     */
    private function currencyContext(CompanyContext $companyContext, CurrencyService $currencyService): array
    {
        $company = $companyContext->getCompany();
        if (! $company) {
            return [new Collection, 'USD'];
        }

        $enabled = $currencyService->enabledForCompany($company);
        $default = $company->default_currency_code ?: ($enabled->first()?->currency?->code ?? 'USD');

        return [$enabled, $default];
    }
}
