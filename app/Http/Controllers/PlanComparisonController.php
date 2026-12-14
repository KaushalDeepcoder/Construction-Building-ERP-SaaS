<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use Illuminate\View\View;

class PlanComparisonController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->with(['modules', 'limits'])
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $modulesCatalog = config('saas.modules', []);
        $limitsCatalog = config('saas.limits', []);

        return view('plans.compare', compact('plans', 'modulesCatalog', 'limitsCatalog'));
    }
}
