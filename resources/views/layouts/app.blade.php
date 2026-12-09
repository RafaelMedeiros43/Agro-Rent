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
                    {{-- Elemento A: "Entrar" / nome do utilizador, "Perfil", "Administração", "Sair" --}}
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
