@extends('layouts.app')

@section('title', 'O meu perfil')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 mb-0">O meu perfil</h1>
                <a href="{{ route('profile.edit') }}" class="btn btn-success">Editar</a>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Nome</dt>
                        <dd class="col-sm-9">{{ $user->name }}</dd>

                        <dt class="col-sm-3">Email</dt>
                        <dd class="col-sm-9">{{ $user->email }}</dd>

                        <dt class="col-sm-3">Morada</dt>
                        <dd class="col-sm-9">{{ $user->address ?? '—' }}</dd>

                        <dt class="col-sm-3">Telefone</dt>
                        <dd class="col-sm-9">{{ $user->phone ?? '—' }}</dd>

                        <dt class="col-sm-3">NIF</dt>
                        <dd class="col-sm-9">{{ $user->nif ?? '—' }}</dd>

                        <dt class="col-sm-3">Papel</dt>
                        <dd class="col-sm-9 mb-0">{{ $user->role->label() }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
