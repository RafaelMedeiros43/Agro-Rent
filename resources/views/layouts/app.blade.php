<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100 bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('home') }}">🚜 {{ config('app.name') }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link @if (request()->routeIs('catalog.*')) active @endif" href="{{ route('catalog.index') }}">Máquinas</a>
                    </li>
                    {{-- Elemento C: links "Carrinho", "Os meus alugueres", "Pagamentos" --}}
                </ul>
                <ul class="navbar-nav">
                    {{-- Elemento A: links conforme o utilizador entrou ou não e o seu papel --}}
                    @auth
                        @if (auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a class="nav-link @if (request()->routeIs('admin.*')) active @endif" href="{{ route('admin.machines.index') }}">Administração</a>
                            </li>
                        @endif
                        <li class="nav-item">
                            <a class="nav-link @if (request()->routeIs('api-token.*')) active @endif" href="{{ route('api-token.show') }}">Token da API</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link @if (request()->routeIs('profile.*')) active @endif" href="{{ route('profile.show') }}">{{ auth()->user()->name }}</a>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-link nav-link">Sair</button>
                            </form>
                        </li>
                    @else
                        <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Entrar</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Registar</a></li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        <x-flash />
        @yield('content')
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container small text-muted">
            {{ config('app.name') }} · Aluguer de máquinas agrícolas · Programação Web {{ date('Y') }}
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
