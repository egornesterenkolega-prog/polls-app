<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Support\Plural;

class CategoryController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Category::class);

        // withCount - один запрос вместо N+1; удалённые опросы не учитываются (SoftDeletes).
        $categories = Category::withCount('polls')->orderBy('title')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function store(CategoryRequest $request)
    {
        $title = $request->validated('title');
        Category::create(['title' => $title, 'title_key' => Category::makeKey($title)]);

        return redirect()->route('admin.categories.index')->with('success', 'Категория создана.');
    }

    public function edit(Category $category)
    {
        $this->authorize('update', $category);

        return view('admin.categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $title = $request->validated('title');
        $category->update(['title' => $title, 'title_key' => Category::makeKey($title)]);

        return redirect()->route('admin.categories.index')->with('success', 'Категория обновлена.');
    }

    public function destroy(Category $category)
    {
        $this->authorize('delete', $category);

        // Считаем в том числе удалённые опросы (то же гарантирует FK ON DELETE RESTRICT).
        $count = $category->polls()->withTrashed()->count();
        if ($count > 0) {
            return back()->with('error', 'Нельзя удалить категорию: в ней '.$count.' '.Plural::choose($count, 'опрос', 'опроса', 'опросов').' (включая удалённые).');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Категория удалена.');
    }
}
