@extends('layouts.app')

@section('title', 'Nova localização')

@section('content')
    <h1 class="h3 mb-3">Nova localização</h1>

    <form method="POST" action="{{ route('admin.locations.store') }}" class="card card-body shadow-sm" style="max-width: 40rem">
        @csrf
        <x-form.input name="name" label="Nome da localização" maxlength="100" required />

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Criar</button>
            <a href="{{ route('admin.locations.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
