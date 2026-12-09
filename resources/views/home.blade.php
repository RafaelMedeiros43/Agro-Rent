@extends('layouts.app')

@section('title', 'Início')

@section('content')
    {{-- Destaque + pesquisa rápida (vai para o catálogo com os filtros) --}}
    <section class="agro-hero p-4 p-lg-5 mb-5 shadow-sm">
        <div class="row g-4 align-items-center position-relative" style="z-index: 1">
            <div class="col-lg-6">
                <x-logo :size="56" class="mb-3" />
                <h1 class="display-5 fw-bold">Máquinas agrícolas quando precisa delas</h1>
                <p class="lead">
                    Tratores, ceifeiras-debulhadoras, pulverizadores e muito mais, em todas as ilhas.
                    Consulte a disponibilidade, escolha as datas e faça o seu pedido online.
                </p>
                <a class="btn btn-warning btn-lg" href="{{ route('catalog.index') }}">Ver catálogo</a>
            </div>
            <div class="col-lg-6">
                <form method="GET" action="{{ route('catalog.index') }}" class="hero-search p-4 shadow">
                    <h2 class="h5 mb-3">Encontre a máquina certa</h2>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label for="home_category" class="form-label small">Categoria</label>
                            <select name="category_id" id="home_category" class="form-select">
                                <option value="">Todas</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="home_location" class="form-label small">Localização</label>
                            <select name="location_id" id="home_location" class="form-select">
                                <option value="">Todas</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}">{{ $location->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="home_start" class="form-label small">De</label>
                            <input type="date" name="start_date" id="home_start" class="form-control" min="{{ today()->toDateString() }}">
                        </div>
                        <div class="col-6">
                            <label for="home_end" class="form-label small">Até</label>
                            <input type="date" name="end_date" id="home_end" class="form-control" min="{{ today()->toDateString() }}">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mt-3">Pesquisar máquinas disponíveis</button>
                </form>
            </div>
        </div>
    </section>

    {{-- Categorias --}}
    @if ($categories->isNotEmpty())
        <section class="mb-5">
            <h2 class="h4 mb-3">Categorias</h2>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                @foreach ($categories as $category)
                    @php $slug = \Illuminate\Support\Str::slug($category->type); @endphp
                    <div class="col">
                        <a href="{{ route('catalog.index', ['category_id' => $category->id]) }}" class="category-tile card h-100">
                            <img src="{{ asset(file_exists(public_path("images/placeholders/{$slug}.svg")) ? "images/placeholders/{$slug}.svg" : 'images/placeholders/maquina.svg') }}"
                                 alt="" loading="lazy">
                            <div class="card-body py-2 text-center fw-semibold small">{{ $category->type }}</div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Como funciona --}}
    <section class="section-sprout rounded-4 p-4 p-lg-5 mb-5">
        <h2 class="h4 mb-4 text-center">Como funciona</h2>
        <div class="row g-4 text-center">
            <div class="col-md-3">
                <span class="step-number mb-2">1</span>
                <h3 class="h6">Escolha</h3>
                <p class="small text-muted mb-0">Pesquise por categoria, marca, localização, preço e datas livres.</p>
            </div>
            <div class="col-md-3">
                <span class="step-number mb-2">2</span>
                <h3 class="h6">Peça</h3>
                <p class="small text-muted mb-0">Junte várias máquinas ao carrinho, cada uma com as suas datas, e submeta o pedido.</p>
            </div>
            <div class="col-md-3">
                <span class="step-number mb-2">3</span>
                <h3 class="h6">Pague</h3>
                <p class="small text-muted mb-0">Depois da aprovação, o pagamento fica registado. Primeiro paga, depois leva a máquina.</p>
            </div>
            <div class="col-md-3">
                <span class="step-number mb-2">4</span>
                <h3 class="h6">Levante e devolva</h3>
                <p class="small text-muted mb-0">Levante na localização indicada e devolva a tempo para evitar penalizações.</p>
            </div>
        </div>
    </section>

    {{-- Vantagens --}}
    <section class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="d-flex gap-3">
                <span class="feature-icon flex-shrink-0" aria-hidden="true">🚜</span>
                <div>
                    <h3 class="h6">Frota variada</h3>
                    <p class="small text-muted mb-0">Máquinas das marcas mais conhecidas, prontas para a sua exploração.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="d-flex gap-3">
                <span class="feature-icon flex-shrink-0" aria-hidden="true">📅</span>
                <div>
                    <h3 class="h6">Disponibilidade em tempo real</h3>
                    <p class="small text-muted mb-0">Veja os períodos ocupados e reserve só quando a máquina está livre.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="d-flex gap-3">
                <span class="feature-icon flex-shrink-0" aria-hidden="true">🌾</span>
                <div>
                    <h3 class="h6">Preço claro</h3>
                    <p class="small text-muted mb-0">Preço por dia, calculado no momento do pedido. Sem surpresas.</p>
                </div>
            </div>
        </div>
    </section>
@endsection
