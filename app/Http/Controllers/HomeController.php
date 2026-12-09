<?php

namespace App\Http\Controllers;

use App\Enums\MachineStatus;
use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use Illuminate\View\View;

/**
 * Página inicial: destaque com pesquisa, números, categorias (máquinas e acessórios),
 * máquinas em destaque e "Como funciona".
 */
class HomeController extends Controller
{
    public function index(): View
    {
        // Categorias com o número de máquinas de cada uma (withCount pela relação categories → models → machines)
        $categories = Category::withCount('machines')->orderBy('type')->get();

        return view('home', [
            'machineCategories' => $categories->where('is_accessory', false)->values(),
            'accessoryCategories' => $categories->where('is_accessory', true)->values(),
            'locations' => Location::orderBy('name')->get(),
            // Máquinas em destaque: 4 disponíveis, das mais baratas por dia
            'featured' => Machine::with(['equipmentModel.category', 'location'])
                ->where('status', MachineStatus::Disponivel)
                ->orderBy('daily_price')
                ->limit(4)
                ->get(),
            'stats' => [
                'machines' => Machine::count(),
                'brands' => EquipmentModel::distinct()->count('brand'),
                'locations' => Location::count(),
                'from' => Machine::min('daily_price'),
            ],
        ]);
    }
}
