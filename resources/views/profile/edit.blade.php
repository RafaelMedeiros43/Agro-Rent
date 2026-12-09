{{--
    Editar o meu perfil (RF05). Elemento A.
    Controller: ProfileController@edit → view('profile.edit', ['user' => auth()->user()])
    Formulário: PUT route('profile.update')
--}}
@extends('layouts.app')

@section('title', 'Editar perfil')

@section('content')
    <x-page-header title="Editar perfil" />

    <form method="POST" action="{{ route('profile.update') }}" class="card card-body" style="max-width: 44rem">
        @csrf
        @method('PUT')
        <p class="small text-muted">Email: <strong>{{ $user->email }}</strong> (não pode ser alterado)</p>
        @include('profile._fields')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
