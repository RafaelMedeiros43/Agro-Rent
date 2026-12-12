<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentStatusRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $this->localUser($request);
        $query = Payment::query()->latest('issue_date');

        if ($user->isAdmin()) {
            $query->with(['rentals.machine.equipmentModel.category', 'rentals.machine.location'])
                ->withCount('rentals');
        } else {
            $userId = $user->getKey();
            $query->whereHas('rentals', fn (Builder $rentals) => $rentals->where('user_id', $userId))
                ->with([
                    // No with() o Laravel passa a relação (HasMany) e não um Builder
                    'rentals' => fn (HasMany $rentals) => $rentals->where('user_id', $userId)
                        ->with(['machine.equipmentModel.category', 'machine.location']),
                ])
                ->withCount(['rentals' => fn (Builder $rentals) => $rentals->where('user_id', $userId)]);
        }

        $payments = $query->paginate(15)->withQueryString();

        return PaymentResource::collection($payments);
    }

    public function show(Request $request, Payment $payment): PaymentResource
    {
        $user = $this->localUser($request);
        abort_unless($user->isAdmin() || $payment->belongsToUser($user), 403);

        $rentals = $payment->rentals()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('user_id', $user->getKey()))
            ->with(['machine.equipmentModel.category', 'machine.location'])
            ->get();
        $payment->setRelation('rentals', $rentals);

        return new PaymentResource($payment);
    }

    public function updateStatus(
        PaymentStatusRequest $request,
        Payment $payment,
        PaymentService $payments,
    ): PaymentResource|JsonResponse {
        $status = PaymentStatus::from($request->validated('status'));

        try {
            $payments->changeStatus($payment, $status);
        } catch (BusinessRuleException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return new PaymentResource($payment->fresh()->load([
            'rentals.machine.equipmentModel.category',
            'rentals.machine.location',
        ]));
    }

    private function localUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
