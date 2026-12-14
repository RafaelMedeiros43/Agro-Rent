{{-- Gestão de alugueres (RF13, RF14): $rentals e $filters --}}
@extends('layouts.app')

@section('title', 'Alugueres')

@use('App\Enums\RentalStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header title="Alugueres" subtitle="Pedidos, levantamentos e devoluções" />

    <form method="GET" action="{{ route('admin.rentals.index') }}" class="row g-2 align-items-center mb-3">
        <div class="col-md-4">
            <input type="search" name="search" class="form-control" placeholder="Nome ou email do cliente" aria-label="Cliente" value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select" aria-label="Estado">
                <option value="">Todos os estados</option>
                @foreach (RentalStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto form-check">
            <input type="checkbox" name="overdue" value="1" id="overdue" class="form-check-input" @checked($filters['overdue'] ?? false)>
            <label for="overdue" class="form-check-label">Em atraso</label>
        </div>
        <div class="col-auto">
            <button class="btn btn-primary">Filtrar</button>
            <a href="{{ route('admin.rentals.index') }}" class="btn btn-outline-secondary">Limpar</a>
        </div>
    </form>

    @if ($rentals->isEmpty())
        <x-empty-state icon="clipboard" message="Não há alugueres." />
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white">
                <thead>
                    <tr><th>#</th><th>Cliente</th><th>Máquina</th><th>Datas</th><th>Estado</th><th class="text-end">Total</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($rentals as $rental)
                        <tr>
                            <td>{{ $rental->id }}</td>
                            <td>{{ $rental->user->name }}</td>
                            <td>{{ $rental->machine->display_name }}<div class="small text-muted">{{ $rental->machine->license_plate }}</div></td>
                            <td>
                                {{ Format::date($rental->start_date) }} a {{ Format::date($rental->end_date) }}
                                @if ($rental->status === RentalStatus::Ativo && $rental->max_date_return->lt(today()))
                                    <span class="badge text-bg-danger">Em atraso</span>
                                @endif
                            </td>
                            <td><x-status-badge :status="$rental->status" /></td>
                            <td class="text-end">{{ Format::money($rental->total_price + $rental->penalty_price) }}</td>
                            <td class="text-end"><a href="{{ route('admin.rentals.show', $rental) }}" class="btn btn-sm btn-primary">Gerir</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $rentals->links('pagination::bootstrap-5') }}
    @endif
@endsection
