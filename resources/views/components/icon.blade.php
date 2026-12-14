{{--
    Ícone SVG simples, de traço, na cor do texto à volta (currentColor).
    Substitui os emojis: todos os ícones têm o mesmo traço e o mesmo tamanho.
    Uso: <x-icon name="tractor" />   <x-icon name="map-pin" :size="16" />
    É decorativo (aria-hidden): o texto ao lado é que diz o que é.
--}}
@props(['name', 'size' => 20])

@php
    // Desenho de cada ícone (grelha de 24×24). Para acrescentar um ícone, basta uma entrada nova.
    $paths = [
        'tractor' => '<path d="M4 13V5h6l2.5 7"/><path d="M12.5 12H20v4"/><path d="M17 12V8"/><circle cx="7.5" cy="16.5" r="3.5"/><circle cx="18" cy="18" r="2"/>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 0 0 5 5L11 20a2.1 2.1 0 0 1-3-3z"/><path d="M14.7 6.3 17 4"/>',
        'map-pin' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'cart' => '<path d="M2 3h3l2.6 12.2a1 1 0 0 0 1 .8h9.7a1 1 0 0 0 1-.8L21 7H6"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'alert' => '<path d="M12 3 2 20h20z"/><path d="M12 10v4"/><path d="M12 17h.01"/>',
        'euro' => '<path d="M18 7a6 6 0 1 0 0 10"/><path d="M4 10h9"/><path d="M4 14h9"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1"/><path d="M9 10h6"/><path d="M9 14h6"/>',
        'search' => '<circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5"/>',
        'sprout' => '<path d="M12 21v-9"/><path d="M12 12c0-4 3-7 8-7 0 4-3 7-8 7z"/><path d="M12 14c0-3-2.5-5-7-5 0 3 2.5 5 7 5z"/>',
        'wheat' => '<path d="M12 22V7"/><path d="M12 7c-2-1-3-3-3-5 2 1 3 3 3 5z"/><path d="M12 7c2-1 3-3 3-5-2 1-3 3-3 5z"/><path d="M12 12c-2-1-3.5-3-3.5-5 2 1 3.5 3 3.5 5z"/><path d="M12 12c2-1 3.5-3 3.5-5-2 1-3.5 3-3.5 5z"/><path d="M12 17c-2-1-3.5-3-3.5-5 2 1 3.5 3 3.5 5z"/><path d="M12 17c2-1 3.5-3 3.5-5-2 1-3.5 3-3.5 5z"/>',
        'droplet' => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/>',
        'tiller' => '<circle cx="8" cy="16" r="4"/><circle cx="8" cy="16" r="1"/><path d="M10.8 13.2 19 5"/><path d="M17 4.5h4"/><path d="M3 21h10"/>',
        'trailer' => '<rect x="2" y="7" width="14" height="9" rx="1"/><path d="M16 13h6"/><circle cx="6" cy="18" r="2"/><circle cx="12" cy="18" r="2"/>',
        'bale' => '<circle cx="8" cy="12" r="6"/><circle cx="8" cy="12" r="2"/><path d="M8 6h8a6 6 0 0 1 0 12H8"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/>',
        'filter' => '<path d="M4 6h16"/><path d="M7 12h10"/><path d="M10 18h4"/>',
        'x' => '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5"/><path d="m11 6-6 6 6 6"/>',
    ];
@endphp

<svg {{ $attributes->class(['agro-icon']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24"
     fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true" focusable="false">{!! $paths[$name] ?? $paths['sprout'] !!}</svg>
