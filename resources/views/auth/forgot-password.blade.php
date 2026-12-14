@extends('layouts.app')

@section('title', 'Recuperar palavra-passe')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Recuperar palavra-passe</h1>
                    <p class="text-muted small">Indique o seu email. Vamos enviar uma ligação para escolher uma nova palavra-passe.</p>

                    <form method="POST" action="{{ route('password.email') }}">
                        @csrf
                        <x-form.input name="email" label="Email" type="email" required autofocus />
                        <button type="submit" class="btn btn-success w-100">Enviar ligação</button>
                    </form>

                    <p class="small mt-3 mb-0"><a href="{{ route('login') }}">Voltar a entrar</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
