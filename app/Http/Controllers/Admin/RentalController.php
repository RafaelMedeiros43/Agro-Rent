<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RentalIndexRequest;
use App\Http\Requests\Admin\ReturnRequest;
use App\Http\Requests\Admin\UpdateRentalDatesRequest;
use App\Models\Rental;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function __construct(private RentalService $rentals) {}

    /** GET /admin/alugueres */
    public function index(RentalIndexRequest $request): View
    {
        $filters = $request->validated();
        $rentals = $this->rentals->search($filters, $request->boolean('overdue'));

        return view('admin.rentals.index', compact('rentals', 'filters'));
    }

    /** GET /admin/alugueres/{rental} */
    public function show(Rental $rental): View
    {
        return view('admin.rentals.show', ['rental' => $this->rentals->withDetails($rental)]);
    }

    /** GET /admin/alugueres/{rental}/editar */
    public function edit(Rental $rental): View
    {
        abort_unless($rental->status === RentalStatus::Pendente, 403);

        return view('admin.rentals.edit', ['rental' => $this->rentals->withDetails($rental)]);
    }

    /** PUT /admin/alugueres/{rental} */
    public function update(UpdateRentalDatesRequest $request, Rental $rental): RedirectResponse
    {
        $this->rentals->updateDates(
            $rental,
            Carbon::parse($request->validated('start_date')),
            Carbon::parse($request->validated('end_date')),
        );

        return redirect()->route('admin.rentals.show', $rental)->with('success', 'Datas do aluguer atualizadas.');
    }

    /** PATCH /admin/alugueres/{rental}/aprovar */
    public function approve(Rental $rental): RedirectResponse
    {
        $this->rentals->approve($rental);

        return back()->with('success', 'Aluguer aprovado.');
    }

    /** PATCH /admin/alugueres/{rental}/rejeitar */
    public function reject(Rental $rental): RedirectResponse
    {
        $this->rentals->reject($rental);

        return back()->with('success', 'Aluguer rejeitado.');
    }

    /** PATCH /admin/alugueres/{rental}/levantamento */
    public function pickup(Rental $rental): RedirectResponse
    {
        $this->rentals->pickup($rental);

        return back()->with('success', 'Levantamento registado.');
    }

    /** PATCH /admin/alugueres/{rental}/devolucao */
    public function registerReturn(ReturnRequest $request, Rental $rental): RedirectResponse
    {
        $this->rentals->registerReturn($rental, Carbon::parse($request->validated('actual_date_return')));

        return back()->with('success', 'Devolução registada.');
    }

    /** DELETE /admin/alugueres/{rental} */
    public function destroy(Rental $rental): RedirectResponse
    {
        $this->rentals->delete($rental);

        return redirect()->route('admin.rentals.index')->with('success', 'Aluguer apagado.');
    }
}
