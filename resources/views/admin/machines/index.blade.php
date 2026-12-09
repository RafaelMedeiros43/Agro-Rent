@extends('layouts.app')

@section('title', 'Máquinas')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Máquinas</h1>
        <a href="{{ route('admin.machines.create') }}" class="btn btn-success">Nova máquina</a>
    </div>

    {{-- Pesquisa por matrícula e filtro por estado --}}
    <form method="GET" action="{{ route('admin.machines.index') }}" class="row g-2 mb-3">
        <div class="col-sm-5">
            <input type="search" name="search" class="form-control" placeholder="Pesquisar matrícula…"
                   value="{{ $filters['search'] ?? '' }}" maxlength="20">
        </div>
        <div class="col-sm-4">
            <select name="status" class="form-select">
                <option value="">Todos os estados</option>
                @foreach (\App\Enums\MachineStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-success flex-grow-1">Filtrar</button>
            <a href="{{ route('admin.machines.index') }}" class="btn btn-outline-secondary">Limpar</a>
        </div>
    </form>

    @if ($machines->isEmpty())
        <div class="alert alert-info">Não há máquinas que correspondam à pesquisa.</div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white shadow-sm">
                <thead>
                    <tr>
                        <th>Matrícula</th>
                        <th>Máquina</th>
                        <th>Localização</th>
                        <th class="text-end">Preço / dia</th>
                        <th>Estado</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($machines as $machine)
                        <tr>
                            <td class="fw-semibold">{{ $machine->license_plate }}</td>
                            <td>{{ $machine->display_name }}</td>
                            <td>{{ $machine->location->name }}</td>
                            <td class="text-end">{{ \App\Support\Format::money($machine->daily_price) }}</td>
                            <td><span class="badge text-bg-{{ $machine->status->badge() }}">{{ $machine->status->label() }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.machines.show', $machine) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                                <a href="{{ route('admin.machines.edit', $machine) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $machines->links('pagination::bootstrap-5') }}
    @endif
@endsection
