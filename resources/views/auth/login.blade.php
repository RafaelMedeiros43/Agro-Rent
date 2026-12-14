@extends('layouts.app')

@section('title', 'Entrar')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-4">Entrar</h1>

                    <form method="POST" action="{{ route('login') }}">
                        @csrf
                        <x-form.input name="email" label="Email" type="email" required autofocus autocomplete="username" />
                        <x-form.input name="password" label="Palavra-passe" type="password" required autocomplete="current-password" />

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember">
                            <label class="form-check-label" for="remember">Manter sessão iniciada</label>
                        </div>

                        <button type="submit" class="btn btn-success w-100">Entrar</button>
                    </form>

                    <div class="d-flex justify-content-between mt-3 small">
                        <a href="{{ route('password.request') }}">Esqueci-me da palavra-passe</a>
                        <a href="{{ route('register') }}">Criar conta</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
