{{--
    Os meus pagamentos (RF15, RF16). Elemento C.
    Variáveis: $payments (paginator, só pagamentos com alugueres do cliente, com withCount('rentals'))
--}}
@extends('layouts.app')

@section('title', 'Os meus pagamentos')

@use('App\Support\Format')

@section('content')
    <x-page-header title="Os meus pagamentos" subtitle="Um pagamento por pedido, com o total das máquinas aprovadas" />

    @if ($payments->isEmpty())
        <x-empty-state icon="💶" message="Ainda não tem pagamentos." />
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Data</th>
                        <th>Descrição</th>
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
                            <td class="small">{{ \Illuminate\Support\Str::limit($payment->description, 60) }}</td>
                            <td class="text-center">{{ $payment->rentals_count ?? $payment->rentals->count() }}</td>
                            <td><x-status-badge :status="$payment->status" /></td>
                            <td class="text-end fw-semibold">{{ Format::money($payment->total_amount) }}</td>
                            <td class="text-end"><a href="{{ route('payments.show', $payment) }}" class="btn btn-sm btn-outline-secondary">Ver</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $payments->links('pagination::bootstrap-5') }}
    @endif
@endsection
