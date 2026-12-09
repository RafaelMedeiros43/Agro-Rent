@extends('layouts.app')

@section('title', 'Novo modelo')

@section('content')
    <h1 class="h3 mb-3">Novo modelo</h1>

    <form method="POST" action="{{ route('admin.equipment-models.store') }}" class="card card-body shadow-sm" style="max-width: 40rem">
        @csrf
        @include('admin.equipment-models._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Criar</button>
            <a href="{{ route('admin.equipment-models.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
