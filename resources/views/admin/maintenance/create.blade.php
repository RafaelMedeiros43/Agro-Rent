@extends('layouts.app')

@section('title', 'Registar manutenção')

@section('content')
    <h1 class="h3 mb-1">Registar manutenção</h1>
    <p class="text-muted">{{ $machine->display_name }} · {{ $machine->license_plate }}</p>

    <form method="POST" action="{{ route('admin.machines.maintenance.store', $machine) }}" class="card card-body shadow-sm" style="max-width: 40rem">
        @csrf
        @include('admin.maintenance._form', ['maintenance' => null])

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Registar</button>
            <a href="{{ route('admin.machines.show', $machine) }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
