@extends('layouts.app')

@section('title', 'Criar conta')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-4">Criar conta</h1>

                    {{-- Quem se regista fica sempre com o papel de cliente (RF03) --}}
                    <form method="POST" action="{{ route('register') }}">
                        @csrf
                        <x-form.input name="name" label="Nome" required autofocus autocomplete="name" />
                        <x-form.input name="email" label="Email" type="email" required autocomplete="username" />
                        <x-form.input name="address" label="Morada" required autocomplete="street-address" />

                        <div class="row">
                            <div class="col-sm-6">
                                <x-form.input name="phone" label="Telefone" inputmode="numeric" maxlength="9" required autocomplete="tel" />
                            </div>
                            <div class="col-sm-6">
                                <x-form.input name="nif" label="NIF" inputmode="numeric" maxlength="9" required />
                            </div>
                        </div>

                        <x-form.input name="password" label="Palavra-passe" type="password" required autocomplete="new-password" />
                        <x-form.input name="password_confirmation" label="Confirmar palavra-passe" type="password" required autocomplete="new-password" />

                        <button type="submit" class="btn btn-success w-100">Criar conta</button>
                    </form>

                    <p class="small mt-3 mb-0">Já tem conta? <a href="{{ route('login') }}">Entrar</a></p>
                </div>
            </div>
        </div>
    </div>
@endsection
