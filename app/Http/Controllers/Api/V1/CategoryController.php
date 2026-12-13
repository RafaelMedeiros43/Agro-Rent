<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * API v1 de categorias (RF21). Ler: qualquer utilizador autenticado. Escrever: só admin.
 * Usa o mesmo CategoryRequest que a administração web.
 */
class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(
            Category::withCount('equipmentModels')->orderBy('type')->paginate(15)
        );
    }

    public function show(Category $category): CategoryResource
    {
        return new CategoryResource($category->loadCount('equipmentModels'));
    }

    // Resposta 201 (o Laravel usa 201 quando o model acabou de ser criado)
    public function store(CategoryRequest $request): CategoryResource
    {
        return new CategoryResource(Category::create($request->validated()));
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return new CategoryResource($category);
    }

    // 204 sem conteúdo; 422 se a categoria ainda tiver modelos
    public function destroy(Category $category): Response|JsonResponse
    {
        if ($category->equipmentModels()->exists()) {
            return response()->json(['message' => 'Não é possível remover: existem registos associados.'], 422);
        }

        $category->delete();

        return response()->noContent();
    }
}
