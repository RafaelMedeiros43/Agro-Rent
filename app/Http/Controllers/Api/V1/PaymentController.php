<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentStatusRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** GET /api/v1/payments */
    public function index(Request $request): AnonymousResourceCollection
    {
        return PaymentResource::collection($this->payments->listFor($request->user()));
    }

    /** GET /api/v1/payments/{payment} */
    public function show(Request $request, Payment $payment): PaymentResource
    {
        abort_unless($request->user()->isAdmin() || $payment->belongsToUser($request->user()), 403);

        return new PaymentResource($this->payments->withDetails($payment, $request->user()));
    }

    /** PATCH /api/v1/payments/{payment}/status */
    public function updateStatus(PaymentStatusRequest $request, Payment $payment): PaymentResource
    {
        $payment = $this->payments->changeStatus($payment, PaymentStatus::from($request->validated('status')));

        return new PaymentResource($this->payments->withDetails($payment, $request->user()));
    }
}
