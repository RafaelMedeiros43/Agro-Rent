@extends('layouts.app')

@section('title', 'Editar localização')

@section('content')
    <h1 class="h3 mb-3">Editar localização</h1>

    <form method="POST" action="{{ route('admin.locations.update', $location) }}" class="card card-body shadow-sm" style="max-width: 40rem">
        @csrf
        @method('PUT')
        <x-form.input name="name" label="Nome da localização" :value="$location->name" maxlength="100" required />

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Guardar</button>
            <a href="{{ route('admin.locations.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
