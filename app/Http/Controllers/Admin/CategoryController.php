<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        $categories = Category::query()
            ->withCount('flowers')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => null,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validatedCategoryData($request));

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validatedCategoryData($request, $category));

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($category): bool {
            $category = Category::query()
                ->whereKey($category->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($category->flowers()->exists()) {
                return false;
            }

            $category->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()
                ->route('admin.categories.index')
                ->with('error', 'This category cannot be deleted because it still has flowers assigned to it.');
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    private function validatedCategoryData(Request $request, ?Category $category = null): array
    {
        if (! $request->filled('slug')) {
            $request->merge([
                'slug' => Str::slug((string) $request->input('name', '')),
            ]);
        }

        $uniqueName = Rule::unique('categories', 'name');
        $uniqueSlug = Rule::unique('categories', 'slug');

        if ($category !== null) {
            $uniqueName->ignore($category->getKey());
            $uniqueSlug->ignore($category->getKey());
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', $uniqueSlug],
            'description' => ['nullable', 'string'],
        ], [
            'name.unique' => 'A category with this name already exists.',
            'slug.unique' => 'This slug is already in use. Please choose another one.',
        ]);
    }
}
