{{--
    Mensagem para listas vazias. Uso: <x-empty-state icon="🚜" message="Ainda não há alugueres.">botão opcional</x-empty-state>
--}}
@props(['icon' => '🌱', 'message'])

<div {{ $attributes->class(['empty-state card']) }}>
    <div class="empty-state__icon mb-2" aria-hidden="true">{{ $icon }}</div>
    <p class="mb-3">{{ $message }}</p>
    {{ $slot }}
</div>
