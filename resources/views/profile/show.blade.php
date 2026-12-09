{{--
    O meu perfil (RF05). Elemento A.
    Controller: ProfileController@show → view('profile.show', ['user' => auth()->user()])
--}}
@extends('layouts.app')

@section('title', 'O meu perfil')

@section('content')
    <x-page-header title="O meu perfil" subtitle="Os seus dados de cliente">
        <a href="{{ route('profile.edit') }}" class="btn btn-primary">Editar perfil</a>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Dados pessoais</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nome</dt>
                        <dd class="col-sm-8">{{ $user->name }}</dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8">{{ $user->email }}</dd>
                        <dt class="col-sm-4">Morada</dt>
                        <dd class="col-sm-8">{{ $user->address ?: '—' }}</dd>
                        <dt class="col-sm-4">Telefone</dt>
                        <dd class="col-sm-8">{{ $user->phone ?: '—' }}</dd>
                        <dt class="col-sm-4">NIF</dt>
                        <dd class="col-sm-8">{{ $user->nif ?: '—' }}</dd>
                        <dt class="col-sm-4">Papel</dt>
                        <dd class="col-sm-8">{{ $user->isAdmin() ? 'Administrador' : 'Cliente' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Segurança</div>
                <div class="card-body">
                    <p class="small text-muted">
                        A palavra-passe é gerida pelo Auth0. Para a alterar, termine a sessão e use
                        "Esqueceu a palavra-passe?" no ecrã de entrada.
                    </p>
                    @if (Route::has('profile.api-token'))
                        <a href="{{ route('profile.api-token') }}" class="btn btn-outline-primary btn-sm">Ver token da API</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
