{{--
    Cartão de uma máquina no catálogo.
    Uso: <x-machine-card :machine="$machine" />
         <x-machine-card :machine="$machine" :stay="$stay" />   (com as datas da pesquisa: mostra o total)
    $stay vem do CatalogController: ['start', 'end', 'days', 'query'] ou null.
    O cartão inteiro é clicável (stretched-link no título).
--}}
@props(['machine', 'stay' => null])

@use('App\Enums\MachineStatus')
@use('App\Support\Format')

@php
    // As datas da pesquisa vão no link, para o detalhe já as ter preenchidas
    $url = route('catalog.show', [$machine] + ($stay['query'] ?? []));
    // Sem fotografias, a imagem é a ilustração da categoria: é decorativa (alt vazio)
    $hasPhoto = ! empty($machine->image_paths);
    $total = $stay ? app(\App\Services\RentalService::class)->priceFor($machine, $stay['start'], $stay['end']) : null;
@endphp

<article class="card machine-card h-100 overflow-hidden">
    <div class="machine-card__img">
        <img src="{{ $machine->cover_image_url }}" alt="{{ $hasPhoto ? $machine->display_name : '' }}" loading="lazy">
        {{-- Só se mostra o estado quando não é o normal (disponível). Com datas escolhidas, a lista
             só tem máquinas livres nessas datas, por isso o estado de hoje não interessa. --}}
        @if ($machine->status !== MachineStatus::Disponivel && ! $stay)
            <x-status-badge :status="$machine->status" />
        @endif
    </div>
    <div class="card-body d-flex flex-column">
        <h2 class="machine-card__title">
            <a href="{{ $url }}" class="stretched-link">{{ $machine->display_name }}</a>
        </h2>
        <p class="machine-card__meta">
            {{ $machine->equipmentModel->category->type }}
            <span class="d-inline-flex align-items-center gap-1">
                <x-icon name="map-pin" :size="16" />{{ $machine->location->label }}
            </span>
        </p>

        <div class="mt-auto">
            <p class="price-tag mb-0">{{ Format::money($machine->daily_price) }} <small>/ dia</small></p>
            @if ($total)
                <p class="machine-card__total mb-0">
                    {{ $stay['days'] }} {{ $stay['days'] === 1 ? 'dia' : 'dias' }}: <strong>{{ Format::money($total) }}</strong>
                </p>
            @endif
            {{-- Pista visual de que o cartão abre o detalhe (o link é o título) --}}
            <span class="machine-card__cta" aria-hidden="true">Ver detalhes <x-icon name="arrow-right" :size="18" /></span>
        </div>
    </div>
</article>
