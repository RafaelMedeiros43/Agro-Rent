{{-- Os meus pagamentos (RF16): $payments paginados --}}
@extends('layouts.app')

@section('title', 'Os meus pagamentos')

@use('App\Support\Format')

@section('content')
    <x-page-header title="Os meus pagamentos" subtitle="Um pagamento por cada pedido" />

    @if ($payments->isEmpty())
        <x-empty-state icon="euro" message="Ainda não tem pagamentos." />
    @else
        <div class="list-group mb-3">
            @foreach ($payments as $payment)
                <a href="{{ route('payments.show', $payment) }}" class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>
                        <strong>Pagamento #{{ $payment->id }}</strong>
                        <span class="d-block small text-muted">{{ Format::date($payment->issue_date) }} · {{ $payment->rentals_count }} máquina(s)</span>
                    </span>
                    <span>
                        <x-status-badge :status="$payment->status" />
                        <strong class="ms-2">{{ Format::money($payment->total_amount) }}</strong>
                    </span>
                </a>
            @endforeach
        </div>

        {{ $payments->links('pagination::bootstrap-5') }}
    @endif
@endsection
