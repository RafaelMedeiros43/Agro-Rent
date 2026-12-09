{{--
    Detalhe de um utilizador com os seus alugueres (RF04). Elemento A.
    Variáveis: $user (com role e rentals.machine.equipmentModel carregados)
--}}
@extends('layouts.app')

@section('title', $user->name)

@use('App\Support\Format')

@section('content')
    <x-page-header :title="$user->name" :subtitle="$user->email">
        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">Editar</a>
        @if ($user->isNot(auth()->user()))
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                  onsubmit="return confirm('Remover este utilizador (também no Auth0)?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Remover</button>
            </form>
        @endif
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Dados</div>
                <div class="card-body">
                    <dl class="mb-0">
                        <dt>Papel</dt>
                        <dd>{{ $user->isAdmin() ? 'Administrador' : 'Cliente' }}</dd>
                        <dt>Morada</dt>
                        <dd>{{ $user->address ?: '—' }}</dd>
                        <dt>Telefone</dt>
                        <dd>{{ $user->phone ?: '—' }}</dd>
                        <dt>NIF</dt>
                        <dd>{{ $user->nif ?: '—' }}</dd>
                        <dt>Conta Auth0</dt>
                        <dd class="mb-0">{{ $user->auth0_id ? 'Ligada' : 'Ainda não entrou na aplicação' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Alugueres</div>
                @if ($user->rentals->isEmpty())
                    <div class="card-body text-muted">Este utilizador ainda não fez alugueres.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Máquina</th>
                                    <th>Datas</th>
                                    <th>Estado</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($user->rentals->sortByDesc('start_date') as $rental)
                                    <tr>
                                        <td>
                                            @if (Route::has('admin.rentals.show'))
                                                <a href="{{ route('admin.rentals.show', $rental) }}">{{ $rental->id }}</a>
                                            @else
                                                {{ $rental->id }}
                                            @endif
                                        </td>
                                        <td>{{ $rental->machine->display_name }}</td>
                                        <td class="small">{{ Format::date($rental->start_date) }} – {{ Format::date($rental->end_date) }}</td>
                                        <td><x-status-badge :status="$rental->status" /></td>
                                        <td class="text-end">{{ Format::money($rental->total_price + $rental->penalty_price) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
