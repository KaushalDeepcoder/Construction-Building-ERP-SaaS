<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlanLimit;
use App\Models\PlanModule;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SubscriptionPlanController extends Controller
{
    public function index(Request $request): View
    {
        $query = SubscriptionPlan::query()->with(['modules', 'limits'])->withCount('subscriptions');

        if ($search = trim((string) $request->input('search'))) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $plans = $query->orderBy('display_order')->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.plans.index', compact('plans'));
    }

    public function create(): View
    {
        return view('admin.plans.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePlan($request);

        DB::transaction(function () use ($validated, $request): void {
            $slug = Str::slug($validated['name']);
            $original = $slug;
            $i = 1;
            while (SubscriptionPlan::withTrashed()->where('slug', $slug)->exists()) {
                $slug = $original.'-'.$i++;
            }

            $plan = SubscriptionPlan::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'monthly_price' => $validated['monthly_price'],
                'yearly_price' => $validated['yearly_price'],
                'currency' => strtoupper($validated['currency']),
                'trial_days' => $validated['trial_days'],
                'features' => $this->parseFeatures($request->input('features_text')),
                'is_active' => $request->boolean('is_active', true),
                'is_featured' => $request->boolean('is_featured', false),
                'display_order' => (int) ($validated['display_order'] ?? 0),
            ]);

            $this->syncPlanModulesAndLimits($plan, $validated);
        });

        return redirect()
            ->route('admin.plans.index')
            ->with('status', 'Subscription plan created successfully.');
    }

    public function edit(SubscriptionPlan $plan): View
    {
        $plan->load(['modules', 'limits']);

        return view('admin.plans.edit', compact('plan'));
    }

    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $this->validatePlan($request);

        DB::transaction(function () use ($plan, $validated, $request): void {
            $plan->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'monthly_price' => $validated['monthly_price'],
                'yearly_price' => $validated['yearly_price'],
                'currency' => strtoupper($validated['currency']),
                'trial_days' => $validated['trial_days'],
                'features' => $request->has('features_text') ? $this->parseFeatures($request->input('features_text')) : $plan->features,
                'is_active' => $request->boolean('is_active'),
                'is_featured' => $request->has('is_featured') ? $request->boolean('is_featured') : $plan->is_featured,
                'display_order' => (int) ($validated['display_order'] ?? $plan->display_order ?? 0),
            ]);

            $this->syncPlanModulesAndLimits($plan, $validated);
        });

        return redirect()
            ->route('admin.plans.index')
            ->with('status', 'Subscription plan updated successfully.');
    }

    public function toggleStatus(SubscriptionPlan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return back()->with('status', 'Plan status updated.');
    }

    public function destroy(SubscriptionPlan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            return back()->withErrors([
                'plan' => 'Cannot delete a plan that has existing subscriptions. Deactivate it instead.',
            ]);
        }

        $plan->delete();

        return redirect()
            ->route('admin.plans.index')
            ->with('status', 'Subscription plan deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePlan(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'yearly_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'max_users' => ['required', 'integer', 'min:-1'],
            'max_sites' => ['required', 'integer', 'min:-1'],
            'storage_mb' => ['nullable', 'integer', 'min:-1'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string', 'max:100'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncPlanModulesAndLimits(SubscriptionPlan $plan, array $validated): void
    {
        $limits = [
            'max_users' => (int) $validated['max_users'],
            'max_sites' => (int) $validated['max_sites'],
            'storage_mb' => (int) ($validated['storage_mb'] ?? -1),
        ];

        foreach ($limits as $key => $value) {
            PlanLimit::query()->updateOrCreate(
                ['plan_id' => $plan->id, 'limit_key' => $key],
                ['limit_value' => $value]
            );
        }

        if (array_key_exists('modules', $validated) || $plan->modules()->count() === 0) {
            $selectedModules = $validated['modules'] ?? array_keys(config('saas.modules', []));
            $plan->modules()->delete();

            foreach ($selectedModules as $moduleKey) {
                PlanModule::create([
                    'plan_id' => $plan->id,
                    'module_key' => $moduleKey,
                    'is_enabled' => true,
                ]);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function parseFeatures(?string $text): array
    {
        if (! $text) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode("\n", $text))));
    }
}
