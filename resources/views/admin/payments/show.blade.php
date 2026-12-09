{{--
    Gerir um pagamento: alugueres, totais, penalizações e mudança de estado (RF16, RF17). Elemento C.
    Variáveis: $payment (com rentals.machine e rentals.user carregados)
    Formulário: PATCH route('admin.payments.status', $payment) com status ∈ pendente|pago|falhado
    ("cancelado" é só automático, quando todos os alugueres são rejeitados/cancelados)
--}}
@extends('layouts.app')

@section('title', 'Pagamento #'.$payment->id)

@use('App\Enums\PaymentStatus')
@use('App\Enums\RentalStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Pagamento #'.$payment->id" :subtitle="'Emitido em '.Format::date($payment->issue_date)">
        <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">Voltar</a>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="small text-muted">Cliente</div>
                    <div class="fw-semibold mb-3">{{ $payment->rentals->first()?->user->name ?? '—' }}</div>
                    <div class="small text-muted">Estado</div>
                    <div class="mb-3"><x-status-badge :status="$payment->status" class="fs-6" /></div>
                    <div class="small text-muted">Total</div>
                    <div class="price-tag fs-3">{{ Format::money($payment->total_amount) }}</div>
                    <p class="small text-muted mt-3 mb-0">{{ $payment->description }}</p>
                </div>
            </div>

            @if ($payment->status !== PaymentStatus::Cancelado)
                <div class="card">
                    <div class="card-header">Mudar estado</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.payments.status', $payment) }}" class="d-flex gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="form-select" aria-label="Novo estado">
                                @foreach ([PaymentStatus::Pendente, PaymentStatus::Pago, PaymentStatus::Falhado] as $status)
                                    <option value="{{ $status->value }}" @selected($payment->status === $status)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary">Guardar</button>
                        </form>
                        @if ($payment->rentals->contains(fn ($r) => $r->status === RentalStatus::Pendente))
                            <p class="small text-warning-emphasis mt-2 mb-0">
                                Ainda há alugueres por decidir: o pagamento só pode passar a "Pago" depois de os aprovar ou rejeitar.
                            </p>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Alugueres deste pagamento</div>
                @include('payments._rentals', ['admin' => true])
            </div>
        </div>
    </div>
@endsection
