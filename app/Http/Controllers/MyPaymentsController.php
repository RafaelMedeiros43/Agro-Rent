<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyPaymentsController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** GET /pagamentos */
    public function index(Request $request): View
    {
        return view('payments.index', ['payments' => $this->payments->listForClient($request->user())]);
    }

    /** GET /pagamentos/{payment} */
    public function show(Request $request, Payment $payment): View
    {
        abort_unless($payment->belongsToUser($request->user()), 403);

        return view('payments.show', ['payment' => $this->payments->withDetails($payment, $request->user())]);
    }
}
