<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Category::query()->withCount('products');
        if ($search = trim((string) $request->input('search'))) {
            $query->where('name', 'like', "%{$search}%");
        }
        $status = $request->input('status');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }
        $categories = $query->latest()->paginate(15)->withQueryString();

        return view('company.categories.index', compact('categories'));
    }

    public function store(Request $request, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['name']);
        $request->merge(['slug' => $slug]);
        $request->validate([
            'slug' => [Rule::unique('categories', 'slug')->where('tenant_id', $context->getTenantId())],
        ]);

        Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('company.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category, TenantContext $context): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['name']);
        $request->merge(['slug' => $slug]);
        $request->validate([
            'slug' => [Rule::unique('categories', 'slug')->where('tenant_id', $context->getTenantId())->ignore($category->id)],
        ]);

        $category->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('company.categories.index')->with('status', 'Category updated.');
    }

    public function toggleStatus(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('status', 'Category status updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return back()->with('status', 'Category deleted.');
    }
}
