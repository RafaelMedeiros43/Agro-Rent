{{--
    Pagamentos (RF17). Elemento C.
    Variáveis: $payments (paginator com rentals.user carregado e withCount('rentals')), $filters (status)
--}}
@extends('layouts.app')

@section('title', 'Pagamentos')

@use('App\Enums\PaymentStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header title="Pagamentos" subtitle="Um pagamento por pedido de aluguer" />

    <form method="GET" action="{{ route('admin.payments.index') }}" class="row g-2 mb-3">
        <div class="col-sm-5 col-md-3">
            <select name="status" class="form-select" aria-label="Estado">
                <option value="">Todos os estados</option>
                @foreach (PaymentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Filtrar</button>
            <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">Limpar</a>
        </div>
    </form>

    @if ($payments->isEmpty())
        <x-empty-state icon="💶" message="Não há pagamentos." />
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Data</th>
                        <th>Cliente</th>
                        <th class="text-center">Máquinas</th>
                        <th>Estado</th>
                        <th class="text-end">Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->id }}</td>
                            <td>{{ Format::date($payment->issue_date) }}</td>
                            <td>{{ $payment->rentals->first()?->user->name ?? '—' }}</td>
                            <td class="text-center">{{ $payment->rentals_count ?? $payment->rentals->count() }}</td>
                            <td><x-status-badge :status="$payment->status" /></td>
                            <td class="text-end fw-semibold">{{ Format::money($payment->total_amount) }}</td>
                            <td class="text-end"><a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-sm btn-primary">Gerir</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $payments->links('pagination::bootstrap-5') }}
    @endif
@endsection
