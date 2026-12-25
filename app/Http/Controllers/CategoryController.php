<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        $categories = auth()->user()
            ->categories()
            ->withCount('projects')
            ->latest()
            ->get();

        return view('categories.index', [
            'categories' => $categories,
            'editingCategory' => null,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        auth()->user()->categories()->create([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'color' => '#2563eb',
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'カテゴリを登録しました。');
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        $categories = auth()->user()
            ->categories()
            ->withCount('projects')
            ->latest()
            ->get();

        return view('categories.index', [
            'categories' => $categories,
            'editingCategory' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $category->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', 'カテゴリを更新しました。');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', 'カテゴリを削除しました。');
    }
}
