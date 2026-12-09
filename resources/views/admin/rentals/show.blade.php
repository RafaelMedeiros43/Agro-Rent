{{--
    Gerir um aluguer (RF13, RF14). Elemento C.
    Variáveis: $rental (com user, machine.equipmentModel, machine.location e payment carregados)
    Só aparecem os botões válidos para o estado atual:
      pendente  → aprovar, rejeitar, editar datas
      aprovado  → registar levantamento (só com pagamento pago)
      ativo     → registar devolução (data)
      rejeitado/cancelado → apagar
--}}
@extends('layouts.app')

@section('title', 'Aluguer #'.$rental->id)

@use('App\Enums\PaymentStatus')
@use('App\Enums\RentalStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Aluguer #'.$rental->id" :subtitle="$rental->user->name.' · '.$rental->machine->display_name">
        <a href="{{ route('admin.rentals.index') }}" class="btn btn-outline-secondary">Voltar</a>
    </x-page-header>

    <div class="mb-4"><x-rental-steps :rental="$rental" /></div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header">Detalhes</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4">Cliente</dt>
                        <dd class="col-sm-8">
                            {{ $rental->user->name }} · {{ $rental->user->email }}
                            @if (Route::has('admin.users.show'))
                                <a href="{{ route('admin.users.show', $rental->user) }}" class="ms-1">ver</a>
                            @endif
                        </dd>
                        <dt class="col-sm-4">Máquina</dt>
                        <dd class="col-sm-8">
                            <a href="{{ route('admin.machines.show', $rental->machine) }}">{{ $rental->machine->display_name }}</a>
                            ({{ $rental->machine->license_plate }}, {{ $rental->machine->location->name }})
                        </dd>
                        <dt class="col-sm-4">Pedido em</dt>
                        <dd class="col-sm-8">{{ Format::date($rental->created_at) }}</dd>
                        <dt class="col-sm-4">Período</dt>
                        <dd class="col-sm-8">{{ Format::date($rental->start_date) }} – {{ Format::date($rental->end_date) }}</dd>
                        <dt class="col-sm-4">Devolução prevista</dt>
                        <dd class="col-sm-8">
                            {{ Format::date($rental->max_date_return) }}
                            @if ($rental->status === RentalStatus::Ativo && $rental->max_date_return->lt(today()))
                                <span class="badge text-bg-danger ms-1">Em atraso</span>
                            @endif
                        </dd>
                        <dt class="col-sm-4">Devolvida em</dt>
                        <dd class="col-sm-8">{{ Format::date($rental->actual_date_return) }}</dd>
                        <dt class="col-sm-4">Preço</dt>
                        <dd class="col-sm-8">{{ Format::money($rental->total_price) }}</dd>
                        <dt class="col-sm-4">Penalização</dt>
                        <dd class="col-sm-8 {{ $rental->penalty_price > 0 ? 'text-danger fw-semibold' : '' }}">{{ Format::money($rental->penalty_price) }}</dd>
                        <dt class="col-sm-4">Pagamento</dt>
                        <dd class="col-sm-8 mb-0">
                            <a href="{{ route('admin.payments.show', $rental->payment) }}">#{{ $rental->payment->id }}</a>
                            <x-status-badge :status="$rental->payment->status" class="ms-1" />
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Ações possíveis no estado atual --}}
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Ações</div>
                <div class="card-body d-grid gap-3">
                    @switch($rental->status)
                        @case(RentalStatus::Pendente)
                            <form method="POST" action="{{ route('admin.rentals.approve', $rental) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success w-100">✓ Aprovar</button>
                            </form>
                            <form method="POST" action="{{ route('admin.rentals.reject', $rental) }}" onsubmit="return confirm('Rejeitar este pedido?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-danger w-100">✗ Rejeitar</button>
                            </form>
                            <a href="{{ route('admin.rentals.edit', $rental) }}" class="btn btn-outline-primary">Editar datas</a>
                            <p class="small text-muted mb-0">Ao aprovar, as datas são verificadas de novo (outros alugueres aprovados e manutenções).</p>
                            @break

                        @case(RentalStatus::Aprovado)
                            @if ($rental->payment->status === PaymentStatus::Pago)
                                <form method="POST" action="{{ route('admin.rentals.pickup', $rental) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-primary w-100">🚜 Registar levantamento</button>
                                </form>
                            @else
                                <button type="button" class="btn btn-primary w-100" disabled>🚜 Registar levantamento</button>
                                <p class="small text-muted mb-0">
                                    Primeiro paga, depois leva: o pagamento
                                    <a href="{{ route('admin.payments.show', $rental->payment) }}">#{{ $rental->payment->id }}</a>
                                    tem de estar <strong>pago</strong>.
                                </p>
                            @endif
                            @break

                        @case(RentalStatus::Ativo)
                            <form method="POST" action="{{ route('admin.rentals.return', $rental) }}">
                                @csrf
                                @method('PATCH')
                                <x-form.input name="actual_date_return" label="Data da devolução" type="date"
                                              :value="today()->toDateString()" :max="today()->toDateString()" required />
                                <button type="submit" class="btn btn-primary w-100">Registar devolução</button>
                            </form>
                            <p class="small text-muted mb-0">Atraso: preço diário × dias de atraso × 1,5.</p>
                            @break

                        @case(RentalStatus::Rejeitado)
                        @case(RentalStatus::Cancelado)
                            <form method="POST" action="{{ route('admin.rentals.destroy', $rental) }}" onsubmit="return confirm('Apagar este aluguer?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger w-100">Apagar aluguer</button>
                            </form>
                            @break

                        @default
                            <p class="text-muted mb-0">Aluguer concluído. Não há ações disponíveis.</p>
                    @endswitch
                </div>
            </div>
        </div>
    </div>
@endsection
