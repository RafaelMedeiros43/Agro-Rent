@extends('layouts.app')

@php
    // "maquinas", "acessorios" ou null (tudo): muda o título e os separadores
    $group = $filters['group'] ?? null;
    $headings = [
        'maquinas' => ['Máquinas', 'Tratores, ceifeiras-debulhadoras e motocultivadores'],
        'acessorios' => ['Acessórios e alfaias', 'Reboques, pulverizadores, enfardadeiras e outros equipamentos para o trator'],
        null => ['Catálogo', 'Máquinas e acessórios para alugar, em todas as ilhas'],
    ];
    [$heading, $subheading] = $headings[$group];
@endphp

@section('title', $heading)

@section('content')
    <x-page-header :title="$heading" :subtitle="$subheading" />

    {{-- Separadores: Tudo / Máquinas / Acessórios --}}
    <ul class="nav nav-pills catalog-tabs mb-4">
        <li class="nav-item"><a class="nav-link @if (! $group) active @endif" href="{{ route('catalog.index') }}">Tudo</a></li>
        <li class="nav-item"><a class="nav-link @if ($group === 'maquinas') active @endif" href="{{ route('catalog.index', ['group' => 'maquinas']) }}">🚜 Máquinas</a></li>
        <li class="nav-item"><a class="nav-link @if ($group === 'acessorios') active @endif" href="{{ route('catalog.index', ['group' => 'acessorios']) }}">🔧 Acessórios</a></li>
    </ul>

    <div class="row g-4">
        {{-- Filtros (GET: ficam no URL e a paginação mantém-nos) --}}
        <aside class="col-lg-3">
            <form method="GET" action="{{ route('catalog.index') }}" class="card card-body shadow-sm">
                <h2 class="h6 mb-3">Filtrar</h2>
                @if ($group)
                    <input type="hidden" name="group" value="{{ $group }}">
                @endif

                <div class="mb-3">
                    <label for="category_id" class="form-label small">Categoria</label>
                    <select name="category_id" id="category_id" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? null) == $category->id)>{{ $category->type }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="brand" class="form-label small">Marca</label>
                    <select name="brand" id="brand" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand }}" @selected(($filters['brand'] ?? null) === $brand)>{{ $brand }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="equipment_model_id" class="form-label small">Modelo</label>
                    <select name="equipment_model_id" id="equipment_model_id" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        @foreach ($equipmentModels as $model)
                            <option value="{{ $model->id }}" @selected(($filters['equipment_model_id'] ?? null) == $model->id)>{{ $model->brand }} {{ $model->model_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="location_id" class="form-label small">Localização</label>
                    <select name="location_id" id="location_id" class="form-select form-select-sm">
                        <option value="">Todas</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(($filters['location_id'] ?? null) == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="min_price" class="form-label small">Preço mín. (€/dia)</label>
                        <input type="number" name="min_price" id="min_price" min="0" step="1" class="form-control form-control-sm"
                               value="{{ $filters['min_price'] ?? '' }}">
                    </div>
                    <div class="col-6">
                        <label for="max_price" class="form-label small">Preço máx. (€/dia)</label>
                        <input type="number" name="max_price" id="max_price" min="0" step="1" class="form-control form-control-sm"
                               value="{{ $filters['max_price'] ?? '' }}">
                    </div>
                </div>

                <p class="small text-muted mb-2">Disponível entre:</p>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="start_date" class="form-label small">Início</label>
                        <input type="date" name="start_date" id="start_date" min="{{ today()->toDateString() }}"
                               class="form-control form-control-sm @error('start_date') is-invalid @enderror"
                               value="{{ $filters['start_date'] ?? '' }}">
                    </div>
                    <div class="col-6">
                        <label for="end_date" class="form-label small">Fim</label>
                        <input type="date" name="end_date" id="end_date" min="{{ today()->toDateString() }}"
                               class="form-control form-control-sm @error('end_date') is-invalid @enderror"
                               value="{{ $filters['end_date'] ?? '' }}">
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success btn-sm flex-grow-1">Pesquisar</button>
                    <a href="{{ route('catalog.index', array_filter(['group' => $group])) }}" class="btn btn-outline-secondary btn-sm">Limpar</a>
                </div>
            </form>
        </aside>

        {{-- Resultados --}}
        <section class="col-lg-9">
            <p class="text-muted small">
                {{ $machines->total() }} {{ $machines->total() === 1 ? 'máquina encontrada' : 'máquinas encontradas' }}
                @if (isset($filters['start_date'], $filters['end_date']))
                    livres entre {{ \App\Support\Format::date(\Carbon\Carbon::parse($filters['start_date'])) }}
                    e {{ \App\Support\Format::date(\Carbon\Carbon::parse($filters['end_date'])) }}
                @endif
            </p>

            @if ($machines->isEmpty())
                <div class="alert alert-info">Não há máquinas que correspondam à pesquisa.</div>
            @else
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3">
                    @foreach ($machines as $machine)
                        <div class="col">
                            <x-machine-card :machine="$machine" />
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $machines->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>
    </div>
@endsection
