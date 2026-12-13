<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReturnRequest;
use App\Http\Requests\Admin\UpdateRentalDatesRequest;
use App\Http\Requests\Api\V1\SubmitRentalsRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\RentalResource;
use App\Models\Rental;
use App\Services\PaymentService;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class RentalController extends Controller
{
    public function __construct(private RentalService $rentals) {}

    /** GET /api/v1/rentals */
    public function index(Request $request): AnonymousResourceCollection
    {
        return RentalResource::collection($this->rentals->listFor($request->user()));
    }

    /** POST /api/v1/rentals */
    public function store(SubmitRentalsRequest $request, PaymentService $payments): JsonResponse
    {
        $payment = $this->rentals->submitCart($request->user(), $request->validated('items'));

        return (new PaymentResource($payments->withDetails($payment, $request->user())))
            ->response()
            ->setStatusCode(201);
    }

    /** GET /api/v1/rentals/{rental} */
    public function show(Request $request, Rental $rental): RentalResource
    {
        abort_unless($request->user()->isAdmin() || $rental->isOwnedBy($request->user()), 403);

        return new RentalResource($this->rentals->withDetails($rental));
    }

    /** PUT /api/v1/rentals/{rental} */
    public function update(UpdateRentalDatesRequest $request, Rental $rental): RentalResource
    {
        $rental = $this->rentals->updateDates(
            $rental,
            Carbon::parse($request->validated('start_date')),
            Carbon::parse($request->validated('end_date')),
        );

        return new RentalResource($this->rentals->withDetails($rental));
    }

    /** DELETE /api/v1/rentals/{rental} */
    public function destroy(Rental $rental): Response
    {
        $this->rentals->delete($rental);

        return response()->noContent();
    }

    /** POST /api/v1/rentals/{rental}/approve */
    public function approve(Rental $rental): RentalResource
    {
        return new RentalResource($this->rentals->withDetails($this->rentals->approve($rental)));
    }

    /** POST /api/v1/rentals/{rental}/reject */
    public function reject(Rental $rental): RentalResource
    {
        return new RentalResource($this->rentals->withDetails($this->rentals->reject($rental)));
    }

    /** POST /api/v1/rentals/{rental}/pickup */
    public function pickup(Rental $rental): RentalResource
    {
        return new RentalResource($this->rentals->withDetails($this->rentals->pickup($rental)));
    }

    /** POST /api/v1/rentals/{rental}/return */
    public function registerReturn(ReturnRequest $request, Rental $rental): RentalResource
    {
        $returnedOn = Carbon::parse($request->validated('actual_date_return'));
        $rental = $this->rentals->registerReturn($rental, $returnedOn);

        return new RentalResource($this->rentals->withDetails($rental));
    }

    /** POST /api/v1/rentals/{rental}/cancel */
    public function cancel(Request $request, Rental $rental): RentalResource
    {
        abort_unless($rental->isOwnedBy($request->user()), 403);

        return new RentalResource($this->rentals->withDetails($this->rentals->cancel($rental)));
    }
}
