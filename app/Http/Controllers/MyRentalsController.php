<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyRentalsController extends Controller
{
    public function __construct(private RentalService $rentals) {}

    /** GET /alugueres */
    public function index(Request $request): View
    {
        return view('rentals.index', ['rentals' => $this->rentals->listForClient($request->user())]);
    }

    /** GET /alugueres/{rental} */
    public function show(Request $request, Rental $rental): View
    {
        abort_unless($rental->isOwnedBy($request->user()), 403);

        return view('rentals.show', ['rental' => $this->rentals->withDetails($rental)]);
    }

    /** PATCH /alugueres/{rental}/cancelar */
    public function cancel(Request $request, Rental $rental): RedirectResponse
    {
        abort_unless($rental->isOwnedBy($request->user()), 403);
        $this->rentals->cancel($rental);

        return redirect()->route('rentals.show', $rental)->with('success', 'Pedido cancelado.');
    }
}
