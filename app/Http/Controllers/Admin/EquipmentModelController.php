<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EquipmentModelRequest;
use App\Models\Category;
use App\Models\EquipmentModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Administração de modelos de equipamento: marca + modelo, numa categoria (RF06).
 */
class EquipmentModelController extends Controller
{
    public function index(): View
    {
        // with('category'): carrega as categorias de uma vez (evita N+1)
        $equipmentModels = EquipmentModel::with('category')
            ->withCount('machines')
            ->orderBy('brand')
            ->orderBy('model_name')
            ->paginate(15);

        return view('admin.equipment-models.index', compact('equipmentModels'));
    }

    public function create(): View
    {
        return view('admin.equipment-models.create', [
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(EquipmentModelRequest $request): RedirectResponse
    {
        EquipmentModel::create($request->validated());

        return redirect()->route('admin.equipment-models.index')->with('success', 'Modelo criado.');
    }

    public function edit(EquipmentModel $equipmentModel): View
    {
        return view('admin.equipment-models.edit', [
            'equipmentModel' => $equipmentModel,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(EquipmentModelRequest $request, EquipmentModel $equipmentModel): RedirectResponse
    {
        $equipmentModel->update($request->validated());

        return redirect()->route('admin.equipment-models.index')->with('success', 'Modelo atualizado.');
    }

    public function destroy(EquipmentModel $equipmentModel): RedirectResponse
    {
        // Não se apaga um modelo que ainda tem máquinas
        if ($equipmentModel->machines()->exists()) {
            return back()->with('error', 'Não é possível remover: existem registos associados.');
        }

        $equipmentModel->delete();

        return redirect()->route('admin.equipment-models.index')->with('success', 'Modelo removido.');
    }

    // Opções do select de categorias: [id => nome]
    private function categoryOptions(): array
    {
        return Category::orderBy('type')->pluck('type', 'id')->all();
    }
}
