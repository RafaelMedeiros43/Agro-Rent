<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Models\Rental;
use App\Models\User;
use App\Services\RentalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyRentalsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $rentals = $user->rentals()
            ->with(['machine.equipmentModel.category', 'machine.location', 'payment'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('rentals.index', compact('rentals'));
    }

    public function show(Request $request, Rental $rental): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $rental->isOwnedBy($user), 403);

        $rental->load(['machine.equipmentModel.category', 'machine.location', 'payment']);

        return view('rentals.show', compact('rental'));
    }

    public function cancel(Request $request, Rental $rental, RentalService $rentals): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $rental->isOwnedBy($user), 403);

        try {
            $rentals->cancel($rental);
        } catch (BusinessRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('rentals.show', $rental)->with('success', 'Pedido cancelado.');
    }
}
