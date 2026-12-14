@extends('layouts.app')

@section('title', 'Editar perfil')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h3 mb-3">Editar perfil</h1>

            {{-- Aparece a quem foi mandado para aqui pelo middleware profile.completed --}}
            @unless ($user->hasCompletedProfile())
                <div class="alert alert-warning">
                    <strong>Complete o seu perfil</strong> (morada, telefone e NIF) para continuar a usar a AgroRent.
                </div>
            @endunless

            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Dados pessoais</h2>
                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PUT')
                        <x-form.input name="name" label="Nome" :value="$user->name" required autocomplete="name" />
                        <x-form.input name="email" label="Email" type="email" :value="$user->email" required autocomplete="username" />
                        <x-form.input name="address" label="Morada" :value="$user->address" required autocomplete="street-address" />

                        <div class="row">
                            <div class="col-sm-6">
                                <x-form.input name="phone" label="Telefone" :value="$user->phone" inputmode="numeric" maxlength="9" required autocomplete="tel" />
                            </div>
                            <div class="col-sm-6">
                                <x-form.input name="nif" label="NIF" :value="$user->nif" inputmode="numeric" maxlength="9" required />
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success">Guardar</button>
                        <a href="{{ route('profile.show') }}" class="btn btn-link">Cancelar</a>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Mudar a palavra-passe</h2>
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf
                        @method('PUT')
                        <x-form.input name="current_password" label="Palavra-passe atual" type="password" required autocomplete="current-password" />
                        <x-form.input name="password" label="Nova palavra-passe" type="password" required autocomplete="new-password" />
                        <x-form.input name="password_confirmation" label="Confirmar nova palavra-passe" type="password" required autocomplete="new-password" />
                        <button type="submit" class="btn btn-outline-success">Mudar palavra-passe</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
