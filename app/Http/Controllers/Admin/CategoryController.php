<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Administração de categorias de máquinas (RF06). Rotas no grupo admin (role:admin).
 */
class CategoryController extends Controller
{
    public function index(): View
    {
        // withCount: número de modelos de cada categoria, numa só query
        $categories = Category::withCount('equipmentModels')->orderBy('type')->paginate(15);

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Categoria criada.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Categoria atualizada.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Não se apaga uma categoria que ainda tem modelos (a FK também o impede, mas assim a mensagem é clara)
        if ($category->equipmentModels()->exists()) {
            return back()->with('error', 'Não é possível remover: existem registos associados.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Categoria removida.');
    }
}
