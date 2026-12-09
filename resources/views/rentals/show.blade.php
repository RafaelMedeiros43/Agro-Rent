{{--
    Detalhe de um aluguer do cliente (RF13, RF15). Elemento C.
    Variáveis: $rental (com machine.equipmentModel.category, machine.location e payment carregados)
    O controller verifica o dono: abort_unless($rental->isOwnedBy($user) || $user->isAdmin(), 403)
--}}
@extends('layouts.app')

@section('title', 'Aluguer #'.$rental->id)

@use('App\Enums\RentalStatus')
@use('App\Enums\PaymentStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Aluguer #'.$rental->id" :subtitle="$rental->machine->display_name">
        @if ($rental->status === RentalStatus::Pendente)
            <form method="POST" action="{{ route('rentals.cancel', $rental) }}" onsubmit="return confirm('Cancelar este pedido?')">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-danger">Cancelar pedido</button>
            </form>
        @endif
        <a href="{{ route('rentals.index') }}" class="btn btn-outline-secondary">Voltar</a>
    </x-page-header>

    <div class="mb-4"><x-rental-steps :rental="$rental" /></div>

    {{-- Mensagens que explicam o próximo passo ao cliente --}}
    @if ($rental->status === RentalStatus::Aprovado && $rental->payment->status !== PaymentStatus::Pago)
        <div class="alert alert-warning">
            O pedido foi aprovado. Assim que o pagamento estiver registado como pago, pode levantar a máquina em
            <strong>{{ $rental->machine->location->name }}</strong>.
        </div>
    @elseif ($rental->status === RentalStatus::Ativo && $rental->max_date_return->lt(today()))
        <div class="alert alert-danger">
            A data de devolução ({{ Format::date($rental->max_date_return) }}) já passou. Cada dia de atraso tem uma
            penalização de 1,5 × o preço diário.
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Máquina</div>
                <div class="card-body d-flex gap-3">
                    <img src="{{ $rental->machine->cover_image_url }}" alt="" width="140" height="105" class="rounded object-fit-cover">
                    <div>
                        <a href="{{ route('catalog.show', $rental->machine) }}" class="fw-semibold">{{ $rental->machine->display_name }}</a>
                        <div class="small text-muted">{{ $rental->machine->equipmentModel->category->type }} · {{ $rental->machine->license_plate }}</div>
                        <div class="small">📍 Levantamento e devolução em {{ $rental->machine->location->name }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Datas e valores</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-6">Início</dt>
                        <dd class="col-6">{{ Format::date($rental->start_date) }}</dd>
                        <dt class="col-6">Fim / devolução</dt>
                        <dd class="col-6">{{ Format::date($rental->max_date_return) }}</dd>
                        <dt class="col-6">Devolvida em</dt>
                        <dd class="col-6">{{ Format::date($rental->actual_date_return) }}</dd>
                        <dt class="col-6">Preço</dt>
                        <dd class="col-6">{{ Format::money($rental->total_price) }}</dd>
                        <dt class="col-6">Penalização</dt>
                        <dd class="col-6 {{ $rental->penalty_price > 0 ? 'text-danger' : '' }}">{{ Format::money($rental->penalty_price) }}</dd>
                        <dt class="col-6">Total</dt>
                        <dd class="col-6 fw-bold">{{ Format::money($rental->total_price + $rental->penalty_price) }}</dd>
                        <dt class="col-6">Pagamento</dt>
                        <dd class="col-6 mb-0">
                            <x-status-badge :status="$rental->payment->status" />
                            @if (Route::has('payments.show'))
                                <a href="{{ route('payments.show', $rental->payment) }}" class="ms-1">ver</a>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
