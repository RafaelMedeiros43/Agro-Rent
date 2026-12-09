<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PaymentIndexRequest;
use App\Http\Requests\Admin\PaymentStatusRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(PaymentIndexRequest $request): View
    {
        $filters = $request->validated();
        $payments = Payment::query()
            ->with('rentals.user')
            ->withCount('rentals')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('issue_date')
            ->paginate(15)
            ->withQueryString();

        return view('admin.payments.index', compact('payments', 'filters'));
    }

    public function show(Payment $payment): View
    {
        $payment->load([
            'rentals.machine.equipmentModel.category',
            'rentals.machine.location',
            'rentals.user',
        ]);

        return view('admin.payments.show', compact('payment'));
    }

    public function updateStatus(
        PaymentStatusRequest $request,
        Payment $payment,
        PaymentService $payments,
    ): RedirectResponse {
        $status = PaymentStatus::from($request->validated('status'));

        try {
            $payments->changeStatus($payment, $status);
        } catch (BusinessRuleException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Estado do pagamento atualizado.');
    }
}
