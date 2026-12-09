<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Administração de localizações (RF06). Rotas no grupo admin (role:admin).
 */
class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Location::withCount('machines')->orderBy('name')->paginate(15);

        return view('admin.locations.index', compact('locations'));
    }

    public function create(): View
    {
        return view('admin.locations.create');
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        Location::create($request->validated());

        return redirect()->route('admin.locations.index')->with('success', 'Localização criada.');
    }

    public function edit(Location $location): View
    {
        return view('admin.locations.edit', compact('location'));
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $location->update($request->validated());

        return redirect()->route('admin.locations.index')->with('success', 'Localização atualizada.');
    }

    public function destroy(Location $location): RedirectResponse
    {
        // Não se apaga uma localização que ainda tem máquinas
        if ($location->machines()->exists()) {
            return back()->with('error', 'Não é possível remover: existem registos associados.');
        }

        $location->delete();

        return redirect()->route('admin.locations.index')->with('success', 'Localização removida.');
    }
}
