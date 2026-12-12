{{-- Gerir um pagamento (RF16, RF17): $payment --}}
@extends('layouts.app')

@section('title', 'Pagamento #'.$payment->id)

@use('App\Enums\PaymentStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Pagamento #'.$payment->id" :subtitle="'Emitido em '.Format::date($payment->issue_date)">
        <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">Voltar</a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body row g-3 align-items-center">
            <div class="col-md-4">
                <div class="fw-bold">{{ $payment->rentals->first()?->user->name }}</div>
                <x-status-badge :status="$payment->status" />
            </div>
            <div class="col-md-3 fs-4 fw-bold">{{ Format::money($payment->total_amount) }}</div>
            <div class="col-md-5">
                @if ($payment->status !== PaymentStatus::Cancelado)
                    <form method="POST" action="{{ route('admin.payments.status', $payment) }}" class="d-flex gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="form-select" aria-label="Novo estado">
                            @foreach ([PaymentStatus::Pendente, PaymentStatus::Pago, PaymentStatus::Falhado] as $status)
                                <option value="{{ $status->value }}" @selected($payment->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary">Guardar</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <p class="text-muted">{{ $payment->description }}</p>

    <div class="card">
        @include('payments._rentals', ['rota' => 'admin.rentals.show'])
    </div>
@endsection
