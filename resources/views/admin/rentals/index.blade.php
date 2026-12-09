{{--
    Gestão de alugueres pelo admin (RF13, RF14). Elemento C.
    Variáveis: $rentals (paginator com user e machine.equipmentModel), $filters (status, overdue, search)
--}}
@extends('layouts.app')

@section('title', 'Alugueres')

@use('App\Enums\RentalStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header title="Alugueres" subtitle="Aprovar, registar levantamentos e devoluções" />

    {{-- Filtros --}}
    <form method="GET" action="{{ route('admin.rentals.index') }}" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="search" class="form-label small">Cliente</label>
                <input type="search" name="search" id="search" class="form-control" placeholder="Nome ou email…" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small">Estado</label>
                <select name="status" id="status" class="form-select">
                    <option value="">Todos</option>
                    @foreach (RentalStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <div class="form-check mb-2">
                    <input type="checkbox" name="overdue" value="1" id="overdue" class="form-check-input" @checked(! empty($filters['overdue']))>
                    <label for="overdue" class="form-check-label small">Só em atraso</label>
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filtrar</button>
                <a href="{{ route('admin.rentals.index') }}" class="btn btn-outline-secondary">Limpar</a>
            </div>
        </div>
    </form>

    @if ($rentals->isEmpty())
        <x-empty-state icon="📋" message="Não há alugueres que correspondam aos filtros." />
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Cliente</th>
                        <th>Máquina</th>
                        <th>Datas</th>
                        <th>Estado</th>
                        <th class="text-end">Total</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rentals as $rental)
                        <tr>
                            <td>{{ $rental->id }}</td>
                            <td>{{ $rental->user->name }}</td>
                            <td>
                                {{ $rental->machine->display_name }}
                                <div class="small text-muted">{{ $rental->machine->license_plate }}</div>
                            </td>
                            <td class="small">
                                {{ Format::date($rental->start_date) }} – {{ Format::date($rental->end_date) }}
                                @if ($rental->status === RentalStatus::Ativo && $rental->max_date_return->lt(today()))
                                    <div><span class="badge text-bg-danger">Em atraso</span></div>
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
