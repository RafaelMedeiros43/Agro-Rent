{{--
    Paginação do catálogo: "Página x de y" com botões grandes (fáceis de tocar no telemóvel).
    Uso: {{ $machines->links('catalog._pagination') }}
--}}
@if ($paginator->hasPages())
    <nav class="catalog-pagination" aria-label="Páginas do catálogo">
        @if ($paginator->onFirstPage())
            <span class="btn btn-outline-primary disabled" aria-disabled="true">
                <x-icon name="arrow-left" :size="18" /> Anterior
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}#resultados" class="btn btn-outline-primary" rel="prev">
                <x-icon name="arrow-left" :size="18" /> Anterior
            </a>
        @endif

        <span class="catalog-pagination__status">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}#resultados" class="btn btn-outline-primary" rel="next">
                Seguinte <x-icon name="arrow-right" :size="18" />
            </a>
        @else
            <span class="btn btn-outline-primary disabled" aria-disabled="true">
                Seguinte <x-icon name="arrow-right" :size="18" />
            </span>
        @endif
    </nav>
@endif
