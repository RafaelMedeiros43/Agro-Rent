@extends('layouts.app')

@section('title', 'Editar categoria')

@section('content')
    <h1 class="h3 mb-3">Editar categoria</h1>

    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="card card-body shadow-sm" style="max-width: 40rem">
        @csrf
        @method('PUT')
        @include('admin.categories._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Guardar</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
