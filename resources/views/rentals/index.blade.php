{{--
    Os meus alugueres (RF13, RF15). Elemento C.
    Variáveis: $rentals (paginator, só do cliente, com machine.equipmentModel carregado)
    Rotas: route('rentals.show', $rental), PATCH route('rentals.cancel', $rental)
--}}
@extends('layouts.app')

@section('title', 'Os meus alugueres')

@use('App\Enums\RentalStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header title="Os meus alugueres" subtitle="Histórico e estado de todos os seus pedidos">
        <a href="{{ route('catalog.index') }}" class="btn btn-warning">Alugar uma máquina</a>
    </x-page-header>

    @if ($rentals->isEmpty())
        <x-empty-state icon="🚜" message="Ainda não fez nenhum aluguer.">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary">Ver máquinas</a>
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white">
                <thead>
                    <tr>
                        <th>Máquina</th>
                        <th>Datas</th>
                        <th>Estado</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rentals as $rental)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $rental->machine->display_name }}</div>
                                <div class="small text-muted">{{ $rental->machine->license_plate }}</div>
                            </td>
                            <td class="small">
                                {{ Format::date($rental->start_date) }} – {{ Format::date($rental->end_date) }}
                                @if ($rental->status === RentalStatus::Ativo && $rental->max_date_return->lt(today()))
                                    <div><span class="badge text-bg-danger">Devolução em atraso</span></div>
                                @endif
                            </td>
                            <td><x-status-badge :status="$rental->status" /></td>
                            <td class="text-end">
                                {{ Format::money($rental->total_price + $rental->penalty_price) }}
                                @if ($rental->penalty_price > 0)
                                    <div class="small text-danger">inclui penalização</div>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('rentals.show', $rental) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                                @if ($rental->status === RentalStatus::Pendente)
                                    <form method="POST" action="{{ route('rentals.cancel', $rental) }}" class="d-inline"
                                          onsubmit="return confirm('Cancelar este pedido?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancelar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $rentals->links('pagination::bootstrap-5') }}
    @endif
@endsection
