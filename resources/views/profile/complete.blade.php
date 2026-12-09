{{--
    Completar o perfil no 1.º login (RF03). Elemento A.
    Controller: ProfileController@complete → view('profile.complete', ['user' => auth()->user()])
    Formulário: PUT route('profile.complete.store')
--}}
@extends('layouts.app')

@section('title', 'Completar perfil')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body p-4">
                    <div class="text-center mb-3">
                        <x-logo :size="48" :text="false" />
                        <h1 class="h4 mt-2">Bem-vindo à AgroRent, {{ $user->name }}!</h1>
                        <p class="text-muted mb-0">Antes de continuar, complete os seus dados. São necessários para os pedidos de aluguer.</p>
                    </div>

                    <form method="POST" action="{{ route('profile.complete.store') }}">
                        @csrf
                        @method('PUT')
                        <p class="small text-muted">Email: <strong>{{ $user->email }}</strong></p>
                        @include('profile._fields')
                        <button type="submit" class="btn btn-primary w-100">Guardar e continuar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
