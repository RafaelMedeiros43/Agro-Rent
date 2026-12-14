@extends('layouts.app')

@use('App\Support\Format')

@php
    // "maquinas", "acessorios" ou null (tudo): muda o título
    $group = $filters['group'] ?? null;
    $headings = [
        'maquinas' => ['Máquinas', 'Tratores, ceifeiras-debulhadoras e motocultivadores'],
        'acessorios' => ['Acessórios e alfaias', 'Reboques, pulverizadores, enfardadeiras e outros equipamentos para o trator'],
        null => ['Catálogo', 'Máquinas e acessórios para alugar, em todas as ilhas'],
    ];
    [$heading, $subheading] = $headings[$group];

    // Valor de um campo: o que o utilizador escreveu (se houve erro) ou o filtro em uso
    $value = fn (string $field) => old($field, $filters[$field] ?? '');

    // Filtros de "Mais filtros" em uso (para o número no botão e para abrir a secção)
    $moreKeys = ['category_id', 'brand', 'equipment_model_id', 'location_id', 'min_price', 'max_price'];
    $moreCount = count(array_intersect_key($filters, array_flip($moreKeys)));
    $moreOpen = $moreCount > 0 || $errors->hasAny($moreKeys);
    $dateErrors = $errors->hasAny(['start_date', 'end_date']);

    $total = $machines->total();
    $noun = match ($group) {
        'maquinas' => $total === 1 ? 'máquina' : 'máquinas',
        'acessorios' => $total === 1 ? 'acessório' : 'acessórios',
        default => $total === 1 ? 'resultado' : 'resultados',
    };
@endphp

{{-- Na 2.ª página em diante, o título diz a página (separadores do browser e histórico) --}}
@section('title', $machines->currentPage() > 1 ? "{$heading} · página {$machines->currentPage()}" : $heading)

{{-- Os erros dos filtros aparecem junto aos campos (não na lista do topo) --}}
@section('inline-errors', true)

@section('content')
    <x-page-header :title="$heading" :subtitle="$subheading" />

    {{-- Um só formulário GET: os filtros ficam no URL e a paginação mantém-nos --}}
    <form method="GET" action="{{ route('catalog.index') }}#resultados" id="filtros">
        @if ($group)
            <input type="hidden" name="group" value="{{ $group }}">
        @endif

        {{-- A pergunta principal do cliente: quando e onde --}}
        <div class="card card-body catalog-search mb-4">
        <fieldset>
            <legend class="h5 mb-1">Quando e onde precisa?</legend>
            <p class="form-text mt-0 mb-3">Escolha as duas datas para ver só o que está livre e o preço total.</p>
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-3">
                    <label for="start_date" class="form-label fw-semibold">De</label>
                    <input type="date" name="start_date" id="start_date" min="{{ today()->toDateString() }}"
                           class="form-control js-start-date @error('start_date') is-invalid @enderror"
                           value="{{ $value('start_date') }}"
                           @error('start_date') aria-describedby="start_date_error" @enderror>
                    @error('start_date') <div class="invalid-feedback" id="start_date_error">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="end_date" class="form-label fw-semibold">Até</label>
                    <input type="date" name="end_date" id="end_date" min="{{ $value('start_date') ?: today()->toDateString() }}"
                           class="form-control js-end-date @error('end_date') is-invalid @enderror"
                           value="{{ $value('end_date') }}"
                           @error('end_date') aria-describedby="end_date_error" @enderror>
                    @error('end_date') <div class="invalid-feedback" id="end_date_error">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-8 col-lg-3">
                    <label for="island" class="form-label fw-semibold">Ilha</label>
                    <select name="island" id="island" class="form-select @error('island') is-invalid @enderror">
                        <option value="">Todas as ilhas</option>
                        @foreach ($islands as $island)
                            <option value="{{ $island }}" @selected($value('island') === $island)>{{ $island }}</option>
                        @endforeach
                    </select>
                    @error('island') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-sm-4 col-lg-3">
                    <button type="submit" class="btn btn-primary w-100 d-flex align-items-center justify-content-center gap-2">
                        <x-icon name="search" /> Pesquisar
                    </button>
                </div>
            </div>
        </fieldset>
        </div>

        <div class="row g-4">
            {{-- Mais filtros: fechados por omissão (abrem se algum estiver em uso) --}}
            <aside class="col-lg-3">
                <button class="btn btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2"
                        type="button" data-bs-toggle="collapse" data-bs-target="#moreFilters"
                        aria-expanded="{{ $moreOpen ? 'true' : 'false' }}" aria-controls="moreFilters">
                    <x-icon name="filter" />
                    Mais filtros{{ $moreCount ? " ({$moreCount})" : '' }}
                </button>

                <div class="collapse @if ($moreOpen) show @endif" id="moreFilters">
                    <div class="card card-body catalog-filters mt-3">
                        <div class="mb-3">
                            <label for="category_id" class="form-label fw-semibold">Categoria</label>
                            <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror">
                                <option value="">Todas</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($value('category_id') == $category->id)>{{ $category->type }}</option>
                                @endforeach
                            </select>
                            @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="location_id" class="form-label fw-semibold">Localidade</label>
                            <select name="location_id" id="location_id" class="form-select @error('location_id') is-invalid @enderror">
                                <option value="">Todas{{ $value('island') ? ' em '.$value('island') : '' }}</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected($value('location_id') == $location->id)>{{ $location->label }}</option>
                                @endforeach
                            </select>
                            @error('location_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="brand" class="form-label fw-semibold">Marca</label>
                            <select name="brand" id="brand" class="form-select">
                                <option value="">Todas</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand }}" @selected($value('brand') === $brand)>{{ $brand }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- O modelo só aparece depois de escolher a marca (e só com os modelos dessa marca) --}}
                        @if ($value('brand'))
                            <div class="mb-3">
                                <label for="equipment_model_id" class="form-label fw-semibold">Modelo</label>
                                <select name="equipment_model_id" id="equipment_model_id" class="form-select @error('equipment_model_id') is-invalid @enderror">
                                    <option value="">Todos os {{ $value('brand') }}</option>
                                    @foreach ($equipmentModels as $model)
                                        <option value="{{ $model->id }}" @selected($value('equipment_model_id') == $model->id)>{{ $model->model_name }}</option>
                                    @endforeach
                                </select>
                                @error('equipment_model_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endif

                        <fieldset class="mb-3">
                            <legend class="form-label fw-semibold mb-1">Preço por dia</legend>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label for="min_price" class="form-label">Desde (€)</label>
                                    <input type="number" name="min_price" id="min_price" min="0" step="1" placeholder="ex.: 50"
                                           class="form-control @error('min_price') is-invalid @enderror" value="{{ $value('min_price') }}">
                                    @error('min_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label for="max_price" class="form-label">Até (€)</label>
                                    <input type="number" name="max_price" id="max_price" min="0" step="1" placeholder="ex.: 300"
                                           class="form-control @error('max_price') is-invalid @enderror" value="{{ $value('max_price') }}">
                                    @error('max_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </fieldset>

                        <button type="submit" class="btn btn-primary w-100">Aplicar filtros</button>
                    </div>
                </div>
            </aside>

            {{-- Resultados --}}
            <section class="col-lg-9" id="resultados" aria-labelledby="resultados-titulo">
                {{-- Datas inválidas: um só aviso (o detalhe do erro está junto ao campo) --}}
                @if ($dateErrors)
                    <div class="alert alert-warning d-flex gap-2 align-items-start" role="alert">
                        <x-icon name="alert" class="mt-1" />
                        <div><strong>As datas não foram aplicadas.</strong> Corrija-as em cima e carregue em Pesquisar.</div>
                    </div>
                @endif

                <div class="catalog-toolbar">
                    <h2 class="h6 mb-0 text-balance" id="resultados-titulo">
                        {{ $total }} {{ $noun }}
                        @if ($stay)
                            livres de {{ Format::date($stay['start']) }} a {{ Format::date($stay['end']) }}
                            ({{ $stay['days'] }} {{ $stay['days'] === 1 ? 'dia' : 'dias' }})
                        @endif
                    </h2>

                    <div class="d-flex align-items-center gap-2">
                        <label for="sort" class="form-label mb-0 text-nowrap">Ordenar por</label>
                        <select name="sort" id="sort" class="form-select">
                            <option value="preco" @selected(($filters['sort'] ?? 'preco') === 'preco')>Preço mais baixo</option>
                            <option value="preco_desc" @selected(($filters['sort'] ?? null) === 'preco_desc')>Preço mais alto</option>
                        </select>
                        <button type="submit" class="btn btn-outline-primary">Ordenar</button>
                    </div>
                </div>

                {{-- Filtros em uso: cada um tira-se com um clique --}}
                @if ($activeFilters || $group)
                    <ul class="catalog-chips list-unstyled" aria-label="Filtros em uso">
                        @if ($group)
                            <li>
                                <a href="{{ route('catalog.index', collect($filters)->except('group')->all()) }}" class="catalog-chip">
                                    Só {{ $group === 'maquinas' ? 'máquinas' : 'acessórios' }}
                                    <x-icon name="x" :size="16" /><span class="visually-hidden">(tirar filtro)</span>
                                </a>
                            </li>
                        @endif
                        @foreach ($activeFilters as $active)
                            <li>
                                <a href="{{ $active['url'] }}" class="catalog-chip">
                                    {{ $active['label'] }}
                                    <x-icon name="x" :size="16" /><span class="visually-hidden">(tirar filtro)</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($machines->isEmpty())
                    {{-- Sem resultados: sugere que filtros tirar --}}
                    <x-empty-state icon="search" message="Não há máquinas que correspondam à pesquisa.">
                        @if ($activeFilters)
                            <p class="text-body-secondary text-pretty mb-2">Experimente tirar um destes filtros:</p>
                            <ul class="list-unstyled d-flex flex-wrap justify-content-center gap-2 mb-3">
                                @foreach ($activeFilters as $active)
                                    <li><a href="{{ $active['url'] }}" class="btn btn-outline-primary">Tirar «{{ $active['label'] }}»</a></li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="{{ route('catalog.index', array_filter(['group' => $group])) }}" class="btn btn-primary">Limpar filtros</a>
                    </x-empty-state>
                @else
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
                        @foreach ($machines as $machine)
                            <div class="col">
                                <x-machine-card :machine="$machine" :stay="$stay" />
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        {{ $machines->links('catalog._pagination') }}
                    </div>
                @endif
            </section>
        </div>
    </form>
@endsection
