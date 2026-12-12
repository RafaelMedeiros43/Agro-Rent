<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentIndexRequest;
use App\Http\Requests\Admin\PaymentStatusRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** GET /admin/pagamentos */
    public function index(PaymentIndexRequest $request): View
    {
        $filters = $request->validated();
        $payments = $this->payments->search($filters);

        return view('admin.payments.index', compact('payments', 'filters'));
    }

    /** GET /admin/pagamentos/{payment} */
    public function show(Request $request, Payment $payment): View
    {
        return view('admin.payments.show', ['payment' => $this->payments->withDetails($payment, $request->user())]);
    }

    /** PATCH /admin/pagamentos/{payment}/estado */
    public function updateStatus(PaymentStatusRequest $request, Payment $payment): RedirectResponse
    {
        $this->payments->changeStatus($payment, PaymentStatus::from($request->validated('status')));

        return back()->with('success', 'Estado do pagamento atualizado.');
    }
}
