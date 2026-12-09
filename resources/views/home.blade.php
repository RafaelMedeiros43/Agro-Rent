@extends('layouts.app')

@section('title', 'Início')

@use('Illuminate\Support\Str')

@php
    // Ícone de cada categoria (os que não estão na lista usam o trator)
    $icons = [
        'tratores' => '🚜', 'ceifeiras-debulhadoras' => '🌾', 'motocultivadores' => '⚙️',
        'pulverizadores' => '💧', 'enfardadeiras' => '🧺', 'reboques' => '🛻',
    ];
    $registerUrl = Route::has('register') ? route('register') : url('/login?screen_hint=signup');
@endphp

{{-- ===================== Destaque de ponta a ponta ===================== --}}
@section('hero')
    <section class="home-hero">
        <div class="home-hero__bg" style="background-image: url('{{ asset('images/hero-campo.svg') }}')"></div>
        <div class="container position-relative">
            <div class="row">
                <div class="col-lg-7 col-xl-6 py-5">
                    <span class="badge home-hero__kicker mb-3">🌱 Aluguer agrícola nos Açores</span>
                    <h1 class="display-4 fw-bold text-white">A máquina certa, no dia certo.</h1>
                    <p class="lead text-white-75 mb-4">
                        Alugue tratores, ceifeiras e acessórios ao dia. Escolha as datas, junte tudo num só pedido
                        e levante na ilha mais perto de si.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('catalog.index', ['group' => 'maquinas']) }}" class="btn btn-warning btn-lg">🚜 Ver máquinas</a>
                        <a href="{{ route('catalog.index', ['group' => 'acessorios']) }}" class="btn btn-outline-light btn-lg">🔧 Ver acessórios</a>
                    </div>
                    @guest
                        <p class="small text-white-75 mt-3 mb-0">
                            Ainda não tem conta? <a href="{{ $registerUrl }}" class="link-warning fw-semibold">Registe-se grátis</a>
                        </p>
                    @endguest
                </div>
            </div>
        </div>
    </section>

    {{-- Pesquisa rápida, por cima do fim do destaque --}}
    <div class="container home-search-wrap">
        <form method="GET" action="{{ route('catalog.index') }}" class="home-search card border-0">
            <div class="card-body p-3 p-lg-4">
                <div class="row g-2 align-items-end">
                    <div class="col-md-6 col-lg-3">
                        <label for="home_group" class="form-label small fw-semibold">O que procura?</label>
                        <select name="group" id="home_group" class="form-select">
                            <option value="">Máquinas e acessórios</option>
                            <option value="maquinas">Só máquinas</option>
                            <option value="acessorios">Só acessórios</option>
                        </select>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <label for="home_location" class="form-label small fw-semibold">Onde?</label>
                        <select name="location_id" id="home_location" class="form-select">
                            <option value="">Todas as ilhas</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}">{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-2">
                        <label for="home_start" class="form-label small fw-semibold">De</label>
                        <input type="date" name="start_date" id="home_start" class="form-control" min="{{ today()->toDateString() }}">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label for="home_end" class="form-label small fw-semibold">Até</label>
                        <input type="date" name="end_date" id="home_end" class="form-control" min="{{ today()->toDateString() }}">
                    </div>
                    <div class="col-lg-2">
                        <button type="submit" class="btn btn-primary w-100">Pesquisar</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('content')
    {{-- ===================== Números ===================== --}}
    <section class="home-stats row g-3 text-center mb-5">
        <div class="col-6 col-lg-3">
            <div class="home-stat"><span class="home-stat__value">{{ $stats['machines'] }}</span><span class="home-stat__label">máquinas e acessórios</span></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="home-stat"><span class="home-stat__value">{{ $stats['brands'] }}</span><span class="home-stat__label">marcas de confiança</span></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="home-stat"><span class="home-stat__value">{{ $stats['locations'] }}</span><span class="home-stat__label">pontos de levantamento</span></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="home-stat">
                <span class="home-stat__value">{{ $stats['from'] ? \App\Support\Format::money($stats['from']) : '—' }}</span>
                <span class="home-stat__label">por dia, desde</span>
            </div>
        </div>
    </section>

    {{-- ===================== Máquinas ===================== --}}
    @foreach ([
        ['Máquinas', 'Potência para lavrar, semear e colher.', $machineCategories, 'maquinas'],
        ['Acessórios', 'Alfaias e equipamentos para o seu trator.', $accessoryCategories, 'acessorios'],
    ] as [$title, $subtitle, $list, $group])
        @if ($list->isNotEmpty())
            <section class="mb-5">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <div>
                        <h2 class="h3 mb-0">{{ $title }}</h2>
                        <p class="text-muted mb-0">{{ $subtitle }}</p>
                    </div>
                    <a href="{{ route('catalog.index', ['group' => $group]) }}" class="btn btn-link fw-semibold">Ver tudo →</a>
                </div>
                <div class="row g-3">
                    @foreach ($list as $category)
                        @php $slug = Str::slug($category->type); @endphp
                        <div class="col-sm-6 col-lg-4">
                            <a href="{{ route('catalog.index', ['group' => $group, 'category_id' => $category->id]) }}" class="home-category">
                                <img src="{{ asset(file_exists(public_path("images/placeholders/{$slug}.svg")) ? "images/placeholders/{$slug}.svg" : 'images/placeholders/maquina.svg') }}"
                                     alt="" loading="lazy">
                                <div class="home-category__overlay">
                                    <span class="home-category__icon" aria-hidden="true">{{ $icons[$slug] ?? '🚜' }}</span>
                                    <div>
                                        <div class="home-category__title">{{ $category->type }}</div>
                                        <div class="home-category__count">{{ $category->machines_count }} {{ $category->machines_count === 1 ? 'disponível para alugar' : 'para alugar' }}</div>
                                    </div>
                                    <span class="home-category__arrow" aria-hidden="true">→</span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    {{-- ===================== Em destaque ===================== --}}
    @if ($featured->isNotEmpty())
        <section class="mb-5">
            <div class="d-flex justify-content-between align-items-end mb-3">
                <div>
                    <h2 class="h3 mb-0">Em destaque</h2>
                    <p class="text-muted mb-0">Disponíveis já, aos melhores preços por dia.</p>
                </div>
                <a href="{{ route('catalog.index') }}" class="btn btn-link fw-semibold">Ver catálogo →</a>
            </div>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
                @foreach ($featured as $machine)
                    <div class="col"><x-machine-card :machine="$machine" /></div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===================== Como funciona ===================== --}}
    <section id="como-funciona" class="home-steps rounded-4 p-4 p-lg-5 mb-5">
        <div class="text-center mb-4">
            <h2 class="h3">Como funciona</h2>
            <p class="text-muted mb-0">Do pedido à devolução em quatro passos.</p>
        </div>
        <div class="row g-4">
            @foreach ([
                ['🔎', 'Escolha', 'Filtre por tipo, marca, ilha, preço e datas livres. Veja os períodos já ocupados.'],
                ['🛒', 'Peça', 'Junte várias máquinas ao carrinho, cada uma com as suas datas, e submeta tudo de uma vez.'],
                ['💶', 'Pague', 'O administrador aprova cada máquina. Primeiro paga, depois leva.'],
                ['🚜', 'Levante e devolva', 'Levante na localização indicada e devolva a tempo para evitar penalizações.'],
            ] as [$icon, $stepTitle, $text])
                <div class="col-sm-6 col-lg-3">
                    <div class="home-step h-100">
                        <div class="home-step__top">
                            <span class="step-number">{{ $loop->iteration }}</span>
                            <span class="fs-3" aria-hidden="true">{{ $icon }}</span>
                        </div>
                        <h3 class="h6 mt-3">{{ $stepTitle }}</h3>
                        <p class="small text-muted mb-0">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===================== Chamada para criar conta ===================== --}}
    <section class="home-cta rounded-4 p-4 p-lg-5 mb-5">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <h2 class="h3 mb-1">A colheita não espera.</h2>
                <p class="mb-0">Reserve hoje as máquinas de que precisa para esta época, sem comprar nem manter.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                @guest
                    <a href="{{ $registerUrl }}" class="btn btn-dark btn-lg">Criar conta grátis</a>
                @else
                    <a href="{{ route('catalog.index') }}" class="btn btn-dark btn-lg">Fazer um pedido</a>
                @endguest
            </div>
        </div>
    </section>

    {{-- ===================== Perguntas frequentes ===================== --}}
    <section class="row g-4 mb-4">
        <div class="col-lg-4">
            <h2 class="h3">Perguntas frequentes</h2>
            <p class="text-muted">As regras do aluguer, explicadas de forma simples.</p>
        </div>
        <div class="col-lg-8">
            <div class="accordion" id="faq">
                @foreach ([
                    ['Como é calculado o preço?', 'Preço diário × número de dias, contando o dia de início e o de fim. O preço fica fixo no momento do pedido.'],
                    ['Posso pedir várias máquinas de uma vez?', 'Sim. Junte-as ao carrinho, cada uma com as suas datas, e submeta. É criado um só pagamento para o pedido.'],
                    ['Quando posso levantar a máquina?', 'Depois de o administrador aprovar o pedido e de o pagamento estar registado como pago.'],
                    ['E se devolver depois da data?', 'Cada dia de atraso custa 1,5 × o preço diário, somado ao pagamento.'],
                    ['Posso cancelar?', 'Sim, enquanto o pedido estiver pendente (ainda não aprovado), na página "Os meus alugueres".'],
                ] as [$question, $answer])
                    <div class="accordion-item">
                        <h3 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#faq{{ $loop->index }}" aria-expanded="false" aria-controls="faq{{ $loop->index }}">
                                {{ $question }}
                            </button>
                        </h3>
                        <div id="faq{{ $loop->index }}" class="accordion-collapse collapse" data-bs-parent="#faq">
                            <div class="accordion-body text-muted">{{ $answer }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
