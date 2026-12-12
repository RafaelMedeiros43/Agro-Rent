{{-- Detalhe de um pagamento do cliente: $payment --}}
@extends('layouts.app')

@section('title', 'Pagamento #'.$payment->id)

@use('App\Enums\PaymentStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Pagamento #'.$payment->id" :subtitle="'Emitido em '.Format::date($payment->issue_date)">
        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Voltar</a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div><x-status-badge :status="$payment->status" /></div>
            <div class="fs-4 fw-bold">Total: {{ Format::money($payment->total_amount) }}</div>
        </div>
    </div>

    @if ($payment->status === PaymentStatus::Pendente)
        <div class="alert alert-info">O pagamento é registado pelo administrador. Depois de pago, pode levantar as máquinas aprovadas.</div>
    @elseif ($payment->status === PaymentStatus::Falhado)
        <div class="alert alert-danger">O pagamento falhou. Contacte-nos antes do levantamento.</div>
    @endif

    <p class="text-muted">{{ $payment->description }}</p>

    <div class="card">
        @include('payments._rentals', ['rota' => 'rentals.show'])
    </div>
@endsection
