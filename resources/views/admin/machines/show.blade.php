@extends('layouts.app')

@section('title', 'Máquina '.$machine->license_plate)

@use('App\Support\Format')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">{{ $machine->display_name }}</h1>
            <p class="text-muted mb-0">
                {{ $machine->license_plate }} · {{ $machine->equipmentModel->category->type }} · {{ $machine->location->name }}
                · {{ Format::money($machine->daily_price) }} / dia
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.machines.edit', $machine) }}" class="btn btn-outline-primary">Editar</a>
            <form method="POST" action="{{ route('admin.machines.destroy', $machine) }}"
                  onsubmit="return confirm('Remover esta máquina e as suas fotografias?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Remover</button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        {{-- Fotografias --}}
        <div class="col-lg-7">
            <div class="row row-cols-2 row-cols-md-3 g-2">
                @foreach ($machine->image_paths ?? [] as $path)
                    <div class="col">
                        <img src="{{ Storage::disk('public')->url($path) }}" class="w-100 object-fit-cover rounded shadow-sm"
                             style="height: 140px" alt="Fotografia {{ $loop->iteration }}">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Estado manual (RF18) --}}
        <div class="col-lg-5">
            <div class="card card-body shadow-sm">
                <h2 class="h6">Estado da máquina</h2>
                <p class="mb-2">
                    Atual: <span class="badge text-bg-{{ $machine->status->badge() }}">{{ $machine->status->label() }}</span>
                </p>
                <form method="POST" action="{{ route('admin.machines.status', $machine) }}" class="d-flex gap-2">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="form-select form-select-sm" aria-label="Novo estado">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($machine->status === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-success">Alterar</button>
                </form>
                <p class="form-text mb-0">"Indisponível" impede novos alugueres. As datas de manutenção bloqueiam só esses dias.</p>
            </div>
        </div>
    </div>

    {{-- Histórico de manutenções (RF19) --}}
    <section class="mt-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Manutenções</h2>
            <a href="{{ route('admin.machines.maintenance.create', $machine) }}" class="btn btn-sm btn-success">Registar manutenção</a>
        </div>

        @if ($maintenanceLogs->isEmpty())
            <p class="text-muted">Esta máquina ainda não teve manutenções.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle bg-white shadow-sm">
                    <thead>
                        <tr>
                            <th>De</th>
                            <th>Até</th>
                            <th>Motivo</th>
                            <th class="text-end">Custo</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($maintenanceLogs as $log)
                            <tr>
                                <td>{{ Format::date($log->start_date) }}</td>
                                <td>{{ Format::date($log->end_date) }}</td>
                                <td>{{ $log->reason }}</td>
                                <td class="text-end">{{ Format::money($log->cost) }}</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.machines.maintenance.edit', [$machine, $log]) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                    <form method="POST" action="{{ route('admin.machines.maintenance.destroy', [$machine, $log]) }}" class="d-inline"
                                          onsubmit="return confirm('Remover este registo?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remover</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Alugueres desta máquina (gestão dos alugueres: Elemento C) --}}
    <section class="mt-4">
        <h2 class="h5">Alugueres</h2>

        @if ($rentals->isEmpty())
            <p class="text-muted">Esta máquina ainda não foi alugada.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle bg-white shadow-sm">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Cliente</th>
                            <th>De</th>
                            <th>Até</th>
                            <th>Estado</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rentals as $rental)
                            <tr>
                                <td>
                                    @if (Route::has('admin.rentals.show'))
                                        <a href="{{ route('admin.rentals.show', $rental) }}">{{ $rental->id }}</a>
                                    @else
                                        {{ $rental->id }}
                                    @endif
                                </td>
                                <td>{{ $rental->user->name }}</td>
                                <td>{{ Format::date($rental->start_date) }}</td>
                                <td>{{ Format::date($rental->end_date) }}</td>
                                <td><span class="badge text-bg-{{ $rental->status->badge() }}">{{ $rental->status->label() }}</span></td>
                                <td class="text-end">{{ Format::money($rental->total_price + $rental->penalty_price) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
