<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReturnRequest;
use App\Http\Requests\Admin\UpdateRentalDatesRequest;
use App\Http\Requests\Api\V1\SubmitRentalsRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\RentalResource;
use App\Models\Rental;
use App\Models\User;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RentalController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->localUser($request);
        $rentals = Rental::query()
            ->with(['machine.equipmentModel.category', 'machine.location'])
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('user_id', $user->getKey()))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return RentalResource::collection($rentals);
    }

    public function store(SubmitRentalsRequest $request, RentalService $rentals): JsonResponse
    {
        try {
            $payment = $rentals->submitCart($this->localUser($request), $request->validated('items'));
        } catch (BusinessRuleException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $payment->load(['rentals.machine.equipmentModel.category', 'rentals.machine.location']);

        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }

    public function show(Request $request, Rental $rental): RentalResource
    {
        $user = $this->localUser($request);
        abort_unless($user->isAdmin() || $rental->isOwnedBy($user), 403);

        return new RentalResource($rental->load(['machine.equipmentModel.category', 'machine.location']));
    }

    // Editar as datas (só admin e só alugueres pendentes); o preço é recalculado no serviço
    public function update(
        UpdateRentalDatesRequest $request,
        Rental $rental,
        RentalService $rentals,
    ): RentalResource|JsonResponse {
        $data = $request->validated();

        return $this->performRentalAction(
            fn () => $rentals->updateDates(
                $rental,
                Carbon::parse($data['start_date']),
                Carbon::parse($data['end_date']),
            ),
            $rental,
        );
    }

    // Apagar (só admin e só alugueres rejeitados ou cancelados)
    public function destroy(Rental $rental, RentalService $rentals): Response|JsonResponse
    {
        try {
            $rentals->delete($rental);
        } catch (BusinessRuleException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->noContent();
    }

    public function approve(Rental $rental, RentalService $rentals): RentalResource|JsonResponse
    {
        return $this->performRentalAction(fn () => $rentals->approve($rental), $rental);
    }

    public function reject(Rental $rental, RentalService $rentals): RentalResource|JsonResponse
    {
        return $this->performRentalAction(fn () => $rentals->reject($rental), $rental);
    }

    public function pickup(Rental $rental, RentalService $rentals): RentalResource|JsonResponse
    {
        return $this->performRentalAction(fn () => $rentals->pickup($rental), $rental);
    }

    public function registerReturn(
        ReturnRequest $request,
        Rental $rental,
        RentalService $rentals,
    ): RentalResource|JsonResponse {
        $returnedOn = Carbon::parse($request->validated('actual_date_return'));

        return $this->performRentalAction(
            fn () => $rentals->registerReturn($rental, $returnedOn),
            $rental,
        );
    }

    public function cancel(Request $request, Rental $rental, RentalService $rentals): RentalResource|JsonResponse
    {
        abort_unless($rental->isOwnedBy($this->localUser($request)), 403);

        return $this->performRentalAction(fn () => $rentals->cancel($rental), $rental);
    }

    private function performRentalAction(callable $action, Rental $rental): RentalResource|JsonResponse
    {
        try {
            $action();
        } catch (BusinessRuleException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return new RentalResource($rental->fresh()->load(['machine.equipmentModel.category', 'machine.location']));
    }

    private function localUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
