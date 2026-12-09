<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RentalIndexRequest;
use App\Http\Requests\Admin\ReturnRequest;
use App\Http\Requests\Admin\UpdateRentalDatesRequest;
use App\Models\Rental;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function index(RentalIndexRequest $request): View
    {
        $filters = $request->validated();
        $rentals = Rental::query()
            ->with(['machine.equipmentModel.category', 'machine.location', 'user', 'payment'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->boolean('overdue'), fn (Builder $query) => $query
                ->where('status', RentalStatus::Ativo)
                ->whereDate('max_date_return', '<', today()))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereHas(
                'user',
                fn (Builder $users) => $users->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
            ))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.rentals.index', compact('rentals', 'filters'));
    }

    public function show(Rental $rental): View
    {
        $rental->load(['machine.equipmentModel.category', 'machine.location', 'user', 'payment']);

        return view('admin.rentals.show', compact('rental'));
    }

    public function edit(Rental $rental): View
    {
        abort_unless($rental->status === RentalStatus::Pendente, 403);
        $rental->load(['machine', 'user']);

        return view('admin.rentals.edit', compact('rental'));
    }

    public function update(
        UpdateRentalDatesRequest $request,
        Rental $rental,
        RentalService $rentals,
    ): RedirectResponse {
        $data = $request->validated();

        try {
            $rentals->updateDates(
                $rental,
                Carbon::parse($data['start_date']),
                Carbon::parse($data['end_date']),
            );
        } catch (BusinessRuleException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.rentals.show', $rental)->with('success', 'Datas do aluguer atualizadas.');
    }

    public function approve(Rental $rental, RentalService $rentals): RedirectResponse
    {
        return $this->perform(fn () => $rentals->approve($rental), 'Aluguer aprovado.');
    }

    public function reject(Rental $rental, RentalService $rentals): RedirectResponse
    {
        return $this->perform(fn () => $rentals->reject($rental), 'Aluguer rejeitado.');
    }

    public function pickup(Rental $rental, RentalService $rentals): RedirectResponse
    {
        return $this->perform(fn () => $rentals->pickup($rental), 'Levantamento registado.');
    }

    public function registerReturn(
        ReturnRequest $request,
        Rental $rental,
        RentalService $rentals,
    ): RedirectResponse {
        $returnedOn = Carbon::parse($request->validated('actual_date_return'));

        return $this->perform(
            fn () => $rentals->registerReturn($rental, $returnedOn),
            'Devolução registada.',
        );
    }

    public function destroy(Rental $rental, RentalService $rentals): RedirectResponse
    {
        try {
            $rentals->delete($rental);
        } catch (BusinessRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.rentals.index')->with('success', 'Aluguer apagado.');
    }

    private function perform(callable $operation, string $success): RedirectResponse
    {
        try {
            $operation();
        } catch (BusinessRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $success);
    }
}
