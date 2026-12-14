@extends('layouts.app')

@section('title', 'Nova palavra-passe')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-4">Nova palavra-passe</h1>

                    <form method="POST" action="{{ route('password.store') }}">
                        @csrf
                        {{-- O token vem na ligação do email --}}
                        <input type="hidden" name="token" value="{{ $request->route('token') }}">

                        <x-form.input name="email" label="Email" type="email" :value="$request->email" required autocomplete="username" />
                        <x-form.input name="password" label="Nova palavra-passe" type="password" required autofocus autocomplete="new-password" />
                        <x-form.input name="password_confirmation" label="Confirmar palavra-passe" type="password" required autocomplete="new-password" />

                        <button type="submit" class="btn btn-primary w-100">Guardar palavra-passe</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
