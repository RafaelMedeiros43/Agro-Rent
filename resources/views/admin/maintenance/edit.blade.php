@extends('layouts.app')

@section('title', 'Editar manutenção')

@section('content')
    <h1 class="h3 mb-1">Editar manutenção</h1>
    <p class="text-muted">{{ $machine->display_name }} · {{ $machine->license_plate }}</p>

    <form method="POST" action="{{ route('admin.machines.maintenance.update', [$machine, $maintenance]) }}" class="card card-body shadow-sm" style="max-width: 40rem">
        @csrf
        @method('PUT')
        @include('admin.maintenance._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Guardar</button>
            <a href="{{ route('admin.machines.show', $machine) }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
