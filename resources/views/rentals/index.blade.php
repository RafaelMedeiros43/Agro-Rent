{{-- Os meus alugueres (RF13, RF15): $rentals paginados --}}
@extends('layouts.app')

@section('title', 'Os meus alugueres')

@use('App\Enums\RentalStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header title="Os meus alugueres" subtitle="Os seus pedidos e o estado de cada um">
        <a href="{{ route('catalog.index') }}" class="btn btn-warning">Novo aluguer</a>
    </x-page-header>

    @if ($rentals->isEmpty())
        <x-empty-state icon="tractor" message="Ainda não tem alugueres." />
    @else
        <div class="row row-cols-1 row-cols-md-2 g-3 mb-3">
            @foreach ($rentals as $rental)
                <div class="col">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between gap-2">
                                <h2 class="h6">{{ $rental->machine->display_name }}</h2>
                                <div><x-status-badge :status="$rental->status" /></div>
                            </div>
                            <p class="small mb-1">{{ Format::date($rental->start_date) }} a {{ Format::date($rental->end_date) }}</p>
                            @if ($rental->status === RentalStatus::Ativo && $rental->max_date_return->lt(today()))
                                <p class="small text-danger mb-1">Devolução em atraso</p>
                            @endif
                            <p class="fw-bold mb-3">{{ Format::money($rental->total_price + $rental->penalty_price) }}</p>

                            <div class="d-flex gap-2">
                                <a href="{{ route('rentals.show', $rental) }}" class="btn btn-sm btn-primary">Ver detalhes</a>
                                @if ($rental->status === RentalStatus::Pendente)
                                    <form method="POST" action="{{ route('rentals.cancel', $rental) }}" onsubmit="return confirm('Cancelar este pedido?')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm btn-outline-danger">Cancelar</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{ $rentals->links('pagination::bootstrap-5') }}
    @endif
@endsection
