{{-- Editar as datas de um aluguer pendente: $rental --}}
@extends('layouts.app')

@section('title', 'Editar aluguer #'.$rental->id)

@use('App\Support\Format')

@section('content')
    <x-page-header :title="'Editar aluguer #'.$rental->id" :subtitle="$rental->machine->display_name" />

    <div class="row">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('admin.rentals.update', $rental) }}" class="card card-body">
                @csrf
                @method('PUT')
                <x-form.input name="start_date" label="Data de início" type="date" :value="$rental->start_date->toDateString()" :min="today()->toDateString()" required />
                <x-form.input name="end_date" label="Data de fim" type="date" :value="$rental->end_date->toDateString()" :min="today()->toDateString()" required />
                <p class="small text-muted">Preço por dia: {{ Format::money($rental->machine->daily_price) }}. O total é recalculado.</p>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary">Guardar</button>
                    <a href="{{ route('admin.rentals.show', $rental) }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
