{{--
    Paginação do catálogo: "Página x de y" com botões grandes (fáceis de tocar no telemóvel).
    Primeira · Anterior · Página x de y · Seguinte · Última. Os links levam a #resultados.
    Uso: {{ $machines->links('catalog._pagination') }}
--}}
@if ($paginator->hasPages())
    <nav class="catalog-pagination" aria-label="Páginas do catálogo">
        {{-- Para trás: primeira página e página anterior --}}
        @if ($paginator->onFirstPage())
            <span class="btn btn-outline-primary disabled catalog-pagination__first" aria-disabled="true">Primeira</span>
            <span class="btn btn-outline-primary disabled" aria-disabled="true">
                <x-icon name="arrow-left" :size="18" /> Anterior
            </span>
        @else
            <a href="{{ $paginator->url(1) }}#resultados" class="btn btn-outline-primary catalog-pagination__first">Primeira</a>
            <a href="{{ $paginator->previousPageUrl() }}#resultados" class="btn btn-outline-primary" rel="prev">
                <x-icon name="arrow-left" :size="18" /> Anterior
            </a>
        @endif

        <span class="catalog-pagination__status">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

        {{-- Para a frente: página seguinte e última página --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}#resultados" class="btn btn-outline-primary" rel="next">
                Seguinte <x-icon name="arrow-right" :size="18" />
            </a>
            <a href="{{ $paginator->url($paginator->lastPage()) }}#resultados" class="btn btn-outline-primary catalog-pagination__last">Última</a>
        @else
            <span class="btn btn-outline-primary disabled" aria-disabled="true">
                Seguinte <x-icon name="arrow-right" :size="18" />
            </span>
            <span class="btn btn-outline-primary disabled catalog-pagination__last" aria-disabled="true">Última</span>
        @endif
    </nav>
@endif
