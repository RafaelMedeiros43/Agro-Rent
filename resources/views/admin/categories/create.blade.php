@extends('layouts.app')

@section('title', 'Nova categoria')

@section('content')
    <h1 class="h3 mb-3">Nova categoria</h1>

    <form method="POST" action="{{ route('admin.categories.store') }}" class="card card-body shadow-sm" style="max-width: 40rem">
        @csrf
        @include('admin.categories._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Criar</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
