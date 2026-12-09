<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyPaymentsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $payments = Payment::query()
            ->whereHas('rentals', fn ($query) => $query->where('user_id', $user->getKey()))
            ->withCount('rentals')
            ->orderByDesc('issue_date')
            ->paginate(10);

        return view('payments.index', compact('payments'));
    }

    public function show(Request $request, Payment $payment): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $payment->belongsToUser($user), 403);

        $payment->load(['rentals.machine.equipmentModel.category', 'rentals.machine.location']);

        return view('payments.show', compact('payment'));
    }
}
