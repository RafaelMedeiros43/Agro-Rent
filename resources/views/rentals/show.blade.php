{{-- Detalhe de um aluguer do cliente (RF15): $rental --}}
@extends('layouts.app')

@section('title', 'Aluguer #'.$rental->id)

@use('App\Enums\PaymentStatus')
@use('App\Enums\RentalStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Aluguer #'.$rental->id" :subtitle="$rental->machine->display_name">
        <a href="{{ route('rentals.index') }}" class="btn btn-outline-secondary">Voltar</a>
    </x-page-header>

    <x-rental-steps :rental="$rental" />

    @if ($rental->status === RentalStatus::Aprovado && $rental->payment->status !== PaymentStatus::Pago)
        <div class="alert alert-warning">Pedido aprovado. Depois de o pagamento estar pago, já pode levantar a máquina.</div>
    @elseif ($rental->status === RentalStatus::Ativo && $rental->max_date_return->lt(today()))
        <div class="alert alert-danger">A devolução está em atraso. Cada dia tem uma penalização de 1,5 × o preço diário.</div>
    @endif

    <div class="card">
        <div class="card-body row g-4">
            <div class="col-md-4">
                <img src="{{ $rental->machine->cover_image_url }}" alt="{{ $rental->machine->display_name }}" class="img-fluid rounded">
            </div>
            <div class="col-md-8">
                <table class="table table-sm">
                    <tr><th>Levantamento em</th><td>{{ $rental->machine->location->name }}</td></tr>
                    <tr><th>Datas</th><td>{{ Format::date($rental->start_date) }} a {{ Format::date($rental->end_date) }}</td></tr>
                    <tr><th>Devolvida em</th><td>{{ Format::date($rental->actual_date_return) }}</td></tr>
                    <tr><th>Preço</th><td>{{ Format::money($rental->total_price) }}</td></tr>
                    <tr><th>Penalização</th><td>{{ Format::money($rental->penalty_price) }}</td></tr>
                    <tr><th>Pagamento</th><td>
                        <x-status-badge :status="$rental->payment->status" />
                        <a href="{{ route('payments.show', $rental->payment) }}" class="ms-2">Ver pagamento</a>
                    </td></tr>
                </table>

                @if ($rental->status === RentalStatus::Pendente)
                    <form method="POST" action="{{ route('rentals.cancel', $rental) }}" onsubmit="return confirm('Cancelar este pedido?')">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-outline-danger">Cancelar pedido</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
