{{--
    Criar utilizador (RF04). Elemento A. Variáveis: $roles ([id => nome])
--}}
@extends('layouts.app')

@section('title', 'Novo utilizador')

@section('content')
    <x-page-header title="Novo utilizador" />

    <form method="POST" action="{{ route('admin.users.store') }}" class="card card-body" style="max-width: 44rem">
        @csrf
        @include('admin.users._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Criar</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
