{{-- Gerir um aluguer: só aparecem os botões permitidos no estado atual --}}
@extends('layouts.app')

@section('title', 'Aluguer #'.$rental->id)

@use('App\Enums\PaymentStatus')
@use('App\Enums\RentalStatus')
@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Aluguer #'.$rental->id" :subtitle="$rental->machine->display_name">
        <a href="{{ route('admin.rentals.index') }}" class="btn btn-outline-secondary">Voltar</a>
    </x-page-header>

    <x-rental-steps :rental="$rental" />

    @if ($rental->status === RentalStatus::Ativo && $rental->max_date_return->lt(today()))
        <div class="alert alert-danger">A devolução está em atraso.</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body table-responsive">
                    <table class="table table-sm mb-0">
                        <tr><th>Cliente</th><td>{{ $rental->user->name }} ({{ $rental->user->email }})</td></tr>
                        <tr><th>Máquina</th><td><a href="{{ route('admin.machines.show', $rental->machine) }}">{{ $rental->machine->display_name }}</a>, {{ $rental->machine->license_plate }}</td></tr>
                        <tr><th>Local</th><td>{{ $rental->machine->location->name }}</td></tr>
                        <tr><th>Datas</th><td>{{ Format::date($rental->start_date) }} a {{ Format::date($rental->end_date) }}</td></tr>
                        <tr><th>Devolvida em</th><td>{{ Format::date($rental->actual_date_return) }}</td></tr>
                        <tr><th>Preço</th><td>{{ Format::money($rental->total_price) }}</td></tr>
                        <tr><th>Penalização</th><td>{{ Format::money($rental->penalty_price) }}</td></tr>
                        <tr><th>Pagamento</th><td>
                            <a href="{{ route('admin.payments.show', $rental->payment) }}">#{{ $rental->payment->id }}</a>
                            <x-status-badge :status="$rental->payment->status" />
                        </td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Ações</div>
                <div class="card-body d-grid gap-2">
                    @if ($rental->status === RentalStatus::Pendente)
                        <form method="POST" action="{{ route('admin.rentals.approve', $rental) }}" class="d-grid">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-success">Aprovar</button>
                        </form>
                        <form method="POST" action="{{ route('admin.rentals.reject', $rental) }}" class="d-grid" onsubmit="return confirm('Rejeitar este pedido?')">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-outline-danger">Rejeitar</button>
                        </form>
                        <a href="{{ route('admin.rentals.edit', $rental) }}" class="btn btn-outline-primary">Editar datas</a>

                    @elseif ($rental->status === RentalStatus::Aprovado)
                        <form method="POST" action="{{ route('admin.rentals.pickup', $rental) }}" class="d-grid">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-primary" @disabled($rental->payment->status !== PaymentStatus::Pago)>Registar levantamento</button>
                        </form>
                        @if ($rental->payment->status !== PaymentStatus::Pago)
                            <p class="small text-muted mb-0">Só é possível levantar a máquina depois de o pagamento estar pago.</p>
                        @endif

                    @elseif ($rental->status === RentalStatus::Ativo)
                        <form method="POST" action="{{ route('admin.rentals.return', $rental) }}">
                            @csrf
                            @method('PATCH')
                            <x-form.input name="actual_date_return" label="Data da devolução" type="date"
                                          :value="today()->toDateString()" :max="today()->toDateString()" required />
                            <button class="btn btn-primary w-100">Registar devolução</button>
                        </form>

                    @elseif ($rental->status === RentalStatus::Devolvido)
                        <p class="text-muted mb-0">Aluguer terminado.</p>

                    @else
                        <form method="POST" action="{{ route('admin.rentals.destroy', $rental) }}" class="d-grid" onsubmit="return confirm('Apagar este aluguer?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger">Apagar aluguer</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
