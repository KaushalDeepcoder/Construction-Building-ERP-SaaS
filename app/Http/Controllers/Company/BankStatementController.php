<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\BankStatement;
use App\Models\BankStatementLine;
use App\Models\ErpPayment;
use App\Services\CompanyContext;
use App\Services\Erp\BankStatementService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BankStatementController extends Controller
{
    public function index(Request $request, CompanyContext $companyContext): View
    {
        $query = BankStatement::query()->with('bankAccount');

        if ($bankId = $request->input('bank_account_id')) {
            $query->where('bank_account_id', $bankId);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $statements = $query->latest('id')->paginate(15)->withQueryString();
        $bankAccounts = BankAccount::query()->orderBy('bank_name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.bank_statements.index', compact('statements', 'bankAccounts', 'defaultCurrencyCode'));
    }

    public function create(CompanyContext $companyContext): View
    {
        $bankAccounts = BankAccount::query()->orderBy('bank_name')->get();
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.bank_statements.create', compact('bankAccounts', 'defaultCurrencyCode'));
    }

    public function store(Request $request, TenantContext $tenantContext, CompanyContext $companyContext): RedirectResponse
    {
        $tenantId = $tenantContext->getTenantId();
        $companyId = $companyContext->getCompanyId();

        $validated = $request->validate([
            'bank_account_id' => ['required', Rule::exists('bank_accounts', 'id')->where('tenant_id', $tenantId)],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
            'opening_balance' => ['required', 'numeric'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'auto_populate' => ['nullable', 'boolean'],
            'lines' => ['nullable', 'array'],
            'lines.*.line_date' => ['required_with:lines.*.description', 'nullable', 'date'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.reference' => ['nullable', 'string', 'max:100'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $statement = DB::transaction(function () use ($validated, $request, $tenantId, $companyId): BankStatement {
            $lines = [];
            if ($request->boolean('auto_populate')) {
                $payments = ErpPayment::query()
                    ->with(['customer', 'supplier'])
                    ->where('bank_account_id', $validated['bank_account_id'])
                    ->whereBetween('payment_date', [$validated['period_from'], $validated['period_to']])
                    ->orderBy('payment_date')
                    ->orderBy('id')
                    ->get();

                foreach ($payments as $p) {
                    $party = $p->party_type === 'customer' ? ($p->customer?->name ?? 'Customer') : ($p->supplier?->name ?? 'Supplier');
                    $lines[] = [
                        'line_date' => $p->payment_date?->toDateString() ?? $validated['period_from'],
                        'description' => ucfirst($p->party_type)." Payment — {$party}",
                        'reference' => $p->reference_no,
                        'credit' => $p->direction === 'inflow' ? (float) $p->amount : 0.0,
                        'debit' => $p->direction === 'outflow' ? (float) $p->amount : 0.0,
                    ];
                }
            } else {
                foreach ($validated['lines'] ?? [] as $line) {
                    if (empty($line['description']) && (float) ($line['debit'] ?? 0) <= 0 && (float) ($line['credit'] ?? 0) <= 0) {
                        continue;
                    }
                    $lines[] = [
                        'line_date' => $line['line_date'] ?? $validated['period_from'],
                        'description' => $line['description'] ?? 'Entry',
                        'reference' => $line['reference'] ?? null,
                        'debit' => round((float) ($line['debit'] ?? 0), 2),
                        'credit' => round((float) ($line['credit'] ?? 0), 2),
                    ];
                }
            }

            $totalCredit = round(collect($lines)->sum('credit'), 2);
            $totalDebit = round(collect($lines)->sum('debit'), 2);
            $opening = round((float) $validated['opening_balance'], 2);
            $closing = round($opening + $totalCredit - $totalDebit, 2);

            $statement = BankStatement::create([
                'tenant_id' => $tenantId,
                'company_id' => $companyId,
                'bank_account_id' => $validated['bank_account_id'],
                'statement_number' => 'BST-'.strtoupper(Str::random(6)),
                'period_from' => $validated['period_from'],
                'period_to' => $validated['period_to'],
                'opening_balance' => $opening,
                'total_credit' => $totalCredit,
                'total_debit' => $totalDebit,
                'closing_balance' => $closing,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($lines as $row) {
                BankStatementLine::create([
                    'tenant_id' => $tenantId,
                    'company_id' => $companyId,
                    'bank_statement_id' => $statement->id,
                    'line_date' => $row['line_date'],
                    'description' => $row['description'],
                    'reference' => $row['reference'],
                    'debit' => $row['debit'],
                    'credit' => $row['credit'],
                    'is_reconciled' => false,
                ]);
            }

            return $statement;
        });

        return redirect()->route('company.bank-statements.show', $statement)->with('status', 'Bank statement created.');
    }

    public function show(BankStatement $bankStatement, CompanyContext $companyContext): View
    {
        $bankStatement->load(['bankAccount', 'lines']);
        $defaultCurrencyCode = $companyContext->getCompany()?->default_currency_code ?? 'USD';

        return view('company.bank_statements.show', compact('bankStatement', 'defaultCurrencyCode'));
    }

    public function confirm(Request $request, BankStatement $bankStatement, BankStatementService $service): RedirectResponse
    {
        $service->confirm($bankStatement, $request->user()?->id);

        return back()->with('status', 'Bank statement confirmed.');
    }

    public function destroy(BankStatement $bankStatement): RedirectResponse
    {
        if ($bankStatement->isConfirmed()) {
            return back()->withErrors(['statement' => 'Confirmed bank statements cannot be deleted.']);
        }

        $bankStatement->lines()->delete();
        $bankStatement->delete();

        return redirect()->route('company.bank-statements.index')->with('status', 'Bank statement deleted.');
    }
}
