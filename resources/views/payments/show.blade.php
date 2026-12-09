{{--
    Detalhe de um pagamento do cliente (RF15, RF16). Elemento C.
    Variáveis: $payment (com rentals.machine carregado)
    O controller verifica o dono: abort_unless($payment->belongsToUser($user) || $user->isAdmin(), 403)
--}}
@extends('layouts.app')

@section('title', 'Pagamento #'.$payment->id)

@use('App\Enums\PaymentStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Pagamento #'.$payment->id" :subtitle="'Emitido em '.Format::date($payment->issue_date)">
        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Voltar</a>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <div class="small text-muted">Estado</div>
                    <div class="mb-3"><x-status-badge :status="$payment->status" class="fs-6" /></div>
                    <div class="small text-muted">Total</div>
                    <div class="price-tag fs-3">{{ Format::money($payment->total_amount) }}</div>
                    <p class="small text-muted mt-3 mb-0">{{ $payment->description }}</p>
                </div>
            </div>
            @if ($payment->status === PaymentStatus::Pendente)
                <div class="alert alert-info mt-3 small">
                    O pagamento é registado pelo administrador. Depois de pago, pode levantar as máquinas aprovadas.
                </div>
            @elseif ($payment->status === PaymentStatus::Falhado)
                <div class="alert alert-danger mt-3 small">O pagamento falhou. Contacte-nos para regularizar antes do levantamento.</div>
            @endif
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Máquinas deste pedido</div>
                @include('payments._rentals', ['admin' => false])
            </div>
        </div>
    </div>
@endsection
