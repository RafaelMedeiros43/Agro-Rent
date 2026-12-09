{{--
    Editar as datas de um aluguer pendente (CRUD do aluguer). Elemento C.
    Variáveis: $rental (com machine e user carregados). Formulário: PUT route('admin.rentals.update', $rental)
--}}
@extends('layouts.app')

@section('title', 'Editar aluguer #'.$rental->id)

@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Editar aluguer #'.$rental->id" :subtitle="$rental->user->name.' · '.$rental->machine->display_name" />

    <form method="POST" action="{{ route('admin.rentals.update', $rental) }}" class="card card-body" style="max-width: 36rem">
        @csrf
        @method('PUT')
        <div class="row">
            <div class="col-sm-6">
                <x-form.input name="start_date" label="Início" type="date" :value="$rental->start_date->toDateString()"
                              :min="today()->toDateString()" required />
            </div>
            <div class="col-sm-6">
                <x-form.input name="end_date" label="Fim" type="date" :value="$rental->end_date->toDateString()"
                              :min="today()->toDateString()" required />
            </div>
        </div>
        <p class="small text-muted">
            Preço diário: {{ Format::money($rental->machine->daily_price) }}. O total é recalculado e as datas são verificadas
            (alugueres aprovados e manutenções).
        </p>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="{{ route('admin.rentals.show', $rental) }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
