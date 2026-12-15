<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Database\QueryException;

class CategoryController extends Controller
{
    public function index()
    {
        // withCount учитывает только неудалённые опросы и не даёт N+1.
        return view('admin.categories.index', ['categories' => Category::withCount('polls')->orderBy('title')->get()]);
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(CategoryRequest $request)
    {
        Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Категория создана.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Категория сохранена.');
    }

    public function destroy(Category $category)
    {
        $count = $category->polls()->withTrashed()->count();
        $error = "Нельзя удалить категорию: в ней есть опросы (с учётом удалённых: $count).";

        if ($count > 0) {
            return back()->with('error', $error);
        }
        try {
            $category->delete();
        } catch (QueryException) {
            // Опрос добавили параллельно — сработал внешний ключ RESTRICT.
            return back()->with('error', 'Нельзя удалить категорию: в ней есть опросы.');
        }

        return back()->with('success', 'Категория удалена.');
    }
}
