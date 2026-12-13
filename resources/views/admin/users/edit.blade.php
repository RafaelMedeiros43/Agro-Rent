{{--
    Editar utilizador e mudar o papel (RF04). Elemento A. Variáveis: $user, $roles ([id => nome])
--}}
@extends('layouts.app')

@section('title', 'Editar utilizador')

@section('content')
    <x-page-header :title="'Editar '.$user->name" />

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="card card-body" style="max-width: 44rem">
        @csrf
        @method('PUT')
        @include('admin.users._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
