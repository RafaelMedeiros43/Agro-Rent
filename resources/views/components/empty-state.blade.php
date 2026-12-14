{{--
    Mensagem para listas vazias. Uso: <x-empty-state icon="tractor" message="Ainda não há alugueres.">botão opcional</x-empty-state>
--}}
@props(['icon' => 'sprout', 'message'])

<div {{ $attributes->class(['empty-state card']) }}>
    <div class="empty-state__icon mb-3"><x-icon :name="$icon" :size="28" /></div>
    <p class="mb-3">{{ $message }}</p>
    {{ $slot }}
</div>
