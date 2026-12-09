{{--
    Logótipo AgroRent: folha + nome. Uso: <x-logo /> ou <x-logo size="48" :text="false" />
    variant="light" para fundos escuros (navbar, rodapé).
--}}
@props(['size' => 36, 'text' => true, 'variant' => 'light'])

<span {{ $attributes->class(['agro-logo d-inline-flex align-items-center gap-2', 'agro-logo--dark' => $variant === 'dark']) }}>
    <img src="{{ asset('images/logo.svg') }}" width="{{ $size }}" height="{{ $size }}" alt="" aria-hidden="true">
    @if ($text)
        <span class="agro-logo__text">Agro<span class="agro-logo__accent">Rent</span></span>
    @endif
</span>
