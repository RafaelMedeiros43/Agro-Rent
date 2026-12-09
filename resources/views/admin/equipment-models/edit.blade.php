@extends('layouts.app')

@section('title', 'Editar modelo')

@section('content')
    <h1 class="h3 mb-3">Editar modelo</h1>

    <form method="POST" action="{{ route('admin.equipment-models.update', $equipmentModel) }}" class="card card-body shadow-sm" style="max-width: 40rem">
        @csrf
        @method('PUT')
        @include('admin.equipment-models._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Guardar</button>
            <a href="{{ route('admin.equipment-models.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
