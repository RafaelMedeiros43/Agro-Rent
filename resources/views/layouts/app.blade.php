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
    {{-- Para quem usa o teclado: salta o menu e vai direto ao conteúdo --}}
    <a href="#conteudo" class="visually-hidden-focusable skip-link">Saltar para o conteúdo</a>

    @php
        // Links consoante o papel. Cada link só aparece se a rota já existir (Route::has),
        // para o site não dar erro antes de cada elemento do grupo juntar a sua parte.
        $authUser = auth()->user();
        $isAdmin = $authUser && method_exists($authUser, 'isAdmin') && $authUser->isAdmin();
        $cartCount = count(session('cart', []));
        $group = request()->routeIs('catalog.index') ? request('group') : null;
        $adminLinks = [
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
        // Registar: o Auth0 abre o ecrã de criar conta com screen_hint=signup (rota "register" do Elemento A)
        $registerUrl = Route::has('register') ? route('register') : url('/login?screen_hint=signup');
        $loginUrl = Route::has('login') ? route('login') : url('/login');
    @endphp

    {{-- Barra fina de informação --}}
    <div class="agro-topbar d-none d-md-block">
        <div class="container d-flex justify-content-between small">
            <span class="d-inline-flex align-items-center gap-1"><x-icon name="map-pin" :size="14" /> Levantamento em 6 ilhas dos Açores</span>
            <span>Primeiro paga, depois leva · Preço por dia, sem surpresas</span>
        </div>
    </div>

    <nav class="navbar navbar-expand-lg navbar-dark agro-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}" aria-label="AgroRent — início">
                <x-logo />
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                {{-- Centro: catálogo (tudo), Máquinas e Acessórios; o item da página atual fica marcado --}}
                <ul class="navbar-nav mx-lg-auto agro-navbar__center">
                    <li class="nav-item">
                        <a class="nav-link @if (request()->routeIs('catalog.*') && ! $group) active @endif" href="{{ route('catalog.index') }}"
                           @if (request()->routeIs('catalog.index') && ! $group) aria-current="page" @endif>Catálogo</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if ($group === 'maquinas') active @endif" href="{{ route('catalog.index', ['group' => 'maquinas']) }}"
                           @if ($group === 'maquinas') aria-current="page" @endif>Máquinas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link @if ($group === 'acessorios') active @endif" href="{{ route('catalog.index', ['group' => 'acessorios']) }}"
                           @if ($group === 'acessorios') aria-current="page" @endif>Acessórios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}#como-funciona">Como funciona</a>
                    </li>
                </ul>

                {{-- Direita: carrinho, administração, conta (ou Registar / Entrar) --}}
                <ul class="navbar-nav align-items-lg-center gap-lg-1">
                    @auth
                        @if (! $isAdmin && Route::has('cart.index'))
                            <li class="nav-item">
                                <a class="nav-link @if (request()->routeIs('cart.*')) active @endif" href="{{ route('cart.index') }}">
                                    <x-icon name="cart" :size="18" class="me-1" />Carrinho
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
                                    @foreach ($adminLinks as $groupName => $links)
                                        <li><h6 class="dropdown-header">{{ $groupName }}</h6></li>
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
                                <x-icon name="user" :size="18" class="me-1" />{{ $authUser->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                @if (Route::has('dashboard'))
                                    <li><a class="dropdown-item" href="{{ route('dashboard') }}">{{ $isAdmin ? 'Dashboard' : 'A minha área' }}</a></li>
                                @endif
                                @if (! $isAdmin && Route::has('rentals.index'))
                                    <li><a class="dropdown-item" href="{{ route('rentals.index') }}">Os meus alugueres</a></li>
                                @endif
                                @if (! $isAdmin && Route::has('payments.index'))
                                    <li><a class="dropdown-item" href="{{ route('payments.index') }}">Os meus pagamentos</a></li>
                                @endif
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
                            <a class="btn btn-outline-light btn-sm px-3 me-lg-1 mb-2 mb-lg-0" href="{{ $registerUrl }}">Registar</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-warning btn-sm px-3" href="{{ $loginUrl }}">Entrar</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    {{-- Zona de ponta a ponta antes do conteúdo (usada pela página inicial) --}}
    @yield('hero')

    <main class="container py-4 flex-grow-1" id="conteudo" tabindex="-1">
        {{-- Páginas que mostram os erros junto aos campos definem @section('inline-errors') --}}
        <x-flash :summary="! View::hasSection('inline-errors')" />
        @yield('content')
    </main>

    <footer class="agro-footer pt-5 pb-3 mt-auto">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <x-logo :size="32" />
                    <p class="small mt-3 mb-0">
                        Aluguer de máquinas agrícolas e acessórios nos Açores. Tratores, ceifeiras, pulverizadores e muito
                        mais, à distância de um pedido.
                    </p>
                </div>
                <div class="col-6 col-lg-2">
                    <h2 class="agro-footer__title">Catálogo</h2>
                    <ul class="list-unstyled small">
                        <li><a href="{{ route('catalog.index', ['group' => 'maquinas']) }}">Máquinas</a></li>
                        <li><a href="{{ route('catalog.index', ['group' => 'acessorios']) }}">Acessórios</a></li>
                        <li><a href="{{ route('catalog.index') }}">Ver tudo</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-3">
                    <h2 class="agro-footer__title">Conta</h2>
                    <ul class="list-unstyled small">
                        @guest
                            <li><a href="{{ $registerUrl }}">Criar conta</a></li>
                            <li><a href="{{ $loginUrl }}">Entrar</a></li>
                        @else
                            @if (Route::has('dashboard'))
                                <li><a href="{{ route('dashboard') }}">A minha área</a></li>
                            @endif
                            @if (Route::has('profile.show'))
                                <li><a href="{{ route('profile.show') }}">O meu perfil</a></li>
                            @endif
                        @endguest
                        <li><a href="{{ route('home') }}#como-funciona">Como funciona</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h2 class="agro-footer__title">Onde estamos</h2>
                    <p class="small mb-0">Ponta Delgada · Ribeira Grande · Lagoa · Angra do Heroísmo · Horta · Vila do Porto</p>
                </div>
            </div>
            <hr class="border-light opacity-25 my-4">
            <div class="d-flex flex-wrap justify-content-between small text-white-75">
                <span>© {{ date('Y') }} AgroRent</span>
                <span>Projeto de Programação Web</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
