<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1f4d2b">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
    @php
        // Links da navbar consoante o papel. Cada link só aparece se a rota já existir (Route::has),
        // para o site não dar erro antes de cada elemento do grupo juntar a sua parte.
        $authUser = auth()->user();
        $isAdmin = $authUser && method_exists($authUser, 'isAdmin') && $authUser->isAdmin();
        $cartCount = count(session('cart', []));
        $adminLinks = [
            'Visão geral' => [
                'dashboard' => 'Dashboard',
            ],
            'Catálogo' => [
                'admin.machines.index' => 'Máquinas',
                'admin.categories.index' => 'Categorias',
                'admin.equipment-models.index' => 'Modelos',
                'admin.locations.index' => 'Localizações',
            ],
            'Alugueres' => [
                'admin.rentals.index' => 'Alugueres',
                'admin.payments.index' => 'Pagamentos',
            ],
            'Pessoas' => [
                'admin.users.index' => 'Utilizadores',
            ],
        ];
    @endphp

    <nav class="navbar navbar-expand-lg navbar-dark agro-navbar shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}" aria-label="AgroRent — início">
                <x-logo />
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                {{-- Links principais --}}
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link @if (request()->routeIs('catalog.*')) active @endif" href="{{ route('catalog.index') }}">Máquinas</a>
                    </li>
                    @auth
                        @if (! $isAdmin)
                            @if (Route::has('rentals.index'))
                                <li class="nav-item">
                                    <a class="nav-link @if (request()->routeIs('rentals.*')) active @endif" href="{{ route('rentals.index') }}">Os meus alugueres</a>
                                </li>
                            @endif
                            @if (Route::has('payments.index'))
                                <li class="nav-item">
                                    <a class="nav-link @if (request()->routeIs('payments.*')) active @endif" href="{{ route('payments.index') }}">Pagamentos</a>
                                </li>
                            @endif
                        @endif
                        @if (Route::has('dashboard'))
                            <li class="nav-item">
                                <a class="nav-link @if (request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}">Dashboard</a>
                            </li>
                        @endif
                    @endauth
                </ul>

                {{-- Lado direito: carrinho, administração, conta --}}
                <ul class="navbar-nav align-items-lg-center gap-lg-1">
                    @auth
                        @if (! $isAdmin && Route::has('cart.index'))
                            <li class="nav-item">
                                <a class="nav-link @if (request()->routeIs('cart.*')) active @endif" href="{{ route('cart.index') }}">
                                    🛒 Carrinho
                                    @if ($cartCount > 0)
                                        <span class="badge rounded-pill cart-count ms-1">{{ $cartCount }}</span>
                                    @endif
                                </a>
                            </li>
                        @endif

                        @if ($isAdmin)
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle @if (request()->routeIs('admin.*')) active @endif" href="#" role="button"
                                   data-bs-toggle="dropdown" aria-expanded="false">Administração</a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @foreach ($adminLinks as $group => $links)
                                        <li><h6 class="dropdown-header">{{ $group }}</h6></li>
                                        @foreach ($links as $routeName => $label)
                                            @if (Route::has($routeName))
                                                <li><a class="dropdown-item" href="{{ route($routeName) }}">{{ $label }}</a></li>
                                            @endif
                                        @endforeach
                                        @if (! $loop->last)
                                            <li><hr class="dropdown-divider"></li>
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                        @endif

                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                👤 {{ $authUser->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                @if (Route::has('profile.show'))
                                    <li><a class="dropdown-item" href="{{ route('profile.show') }}">O meu perfil</a></li>
                                @endif
                                @if (Route::has('profile.api-token'))
                                    <li><a class="dropdown-item" href="{{ route('profile.api-token') }}">Token da API</a></li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                {{-- /logout é a rota do Auth0 (SDK) --}}
                                <li><a class="dropdown-item text-danger" href="{{ Route::has('logout') ? route('logout') : url('/logout') }}">Sair</a></li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="btn btn-warning btn-sm px-3" href="{{ Route::has('login') ? route('login') : url('/login') }}">Entrar</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4 flex-grow-1">
        <x-flash />
        @yield('content')
    </main>

    <footer class="agro-footer py-4 mt-auto">
        <div class="container">
            <div class="row g-3 align-items-center">
                <div class="col-md-6">
                    <x-logo :size="28" />
                    <p class="small mb-0 mt-2">Aluguer de máquinas agrícolas nos Açores — tratores, ceifeiras, pulverizadores e muito mais.</p>
                </div>
                <div class="col-md-6 text-md-end small">
                    <a href="{{ route('catalog.index') }}">Catálogo</a>
                    @if (Route::has('dashboard'))
                        · <a href="{{ route('dashboard') }}">Área pessoal</a>
                    @endif
                    <div class="mt-1">Programação Web {{ date('Y') }}</div>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
