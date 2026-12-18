<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Concerns\InteractsWithSiteAccess;
use App\Http\Controllers\Concerns\ValidatesCompanyRecords;
use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Models\Site;
use App\Models\SiteBudget;
use App\Services\Erp\SiteBudgetService;
use App\Services\Erp\SiteFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteBudgetController extends Controller
{
    use InteractsWithSiteAccess, ValidatesCompanyRecords;

    public function index(Request $request, SiteFinanceService $finance): View
    {
        $sites = $this->accessibleSites();
        $selectedId = (int) $request->integer('site_id');
        $visible = $selectedId ? $sites->where('id', $selectedId)->values() : $sites;

        $overview = $finance->overview($visible->pluck('id')->all());
        $heads = [];
        foreach ($visible as $site) {
            $heads[$site->id] = $finance->costHeads($site, $overview[$site->id]);
        }

        return view('company.site_budgets.index', [
            'sites' => $sites,
            'visibleSites' => $visible,
            'selectedId' => $selectedId,
            'overview' => $overview,
            'heads' => $heads,
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'headTypes' => SiteBudget::HEAD_TYPES,
            'currencyCode' => $this->activeCompany()->default_currency_code ?? 'USD',
        ]);
    }

    public function store(Request $request, SiteBudgetService $budgets): RedirectResponse
    {
        $validated = $request->validate($this->rules() + ['site_id' => ['required', $this->companyExists('sites')]]);
        $this->assertSiteSelectable((int) $validated['site_id']);

        $budgets->save(Site::query()->findOrFail($validated['site_id']), $validated);

        return back()->with('status', 'Cost head budget added.');
    }

    public function update(Request $request, SiteBudget $siteBudget, SiteBudgetService $budgets): RedirectResponse
    {
        $this->abortUnlessSiteAccessible($siteBudget->site_id);
        $validated = $request->validate($this->rules());

        $budgets->save($siteBudget->site()->firstOrFail(), $validated, $siteBudget);

        return back()->with('status', 'Cost head budget updated.');
    }

    public function destroy(SiteBudget $siteBudget): RedirectResponse
    {
        $this->abortUnlessSiteAccessible($siteBudget->site_id);
        $siteBudget->delete();

        return back()->with('status', 'Cost head budget removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'head_type' => ['required', Rule::in(array_keys(SiteBudget::HEAD_TYPES))],
            'expense_category_id' => ['nullable', 'required_if:head_type,'.SiteBudget::HEAD_EXPENSE, $this->companyExists('expense_categories')],
            'cost_head' => ['nullable', 'string', 'max:150'],
            'allocated_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
