{{--
    Cabeçalho de página: título, subtítulo opcional e botões à direita.
    Uso: <x-page-header title="Máquinas" subtitle="Gestão do inventário">
             <a href="..." class="btn btn-primary">Nova</a>
         </x-page-header>
--}}
@props(['title', 'subtitle' => null])

<div class="page-header d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1 class="h3">{{ $title }}</h1>
        @if ($subtitle)
            <div class="page-header__subtitle">{{ $subtitle }}</div>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="d-flex flex-wrap gap-2">{{ $slot }}</div>
    @endif
</div>
