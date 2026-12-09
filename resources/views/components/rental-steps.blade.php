{{--
    Linha do tempo do aluguer: pendente → aprovado → ativo → devolvido.
    Rejeitado/cancelado aparecem como aviso em vez da linha. Uso: <x-rental-steps :rental="$rental" />
--}}
@props(['rental'])

@php
    $steps = ['pendente' => 'Pedido', 'aprovado' => 'Aprovado', 'ativo' => 'Levantado', 'devolvido' => 'Devolvido'];
    $current = $rental->status->value;
    $currentIndex = array_search($current, array_keys($steps), true);
@endphp

@if ($currentIndex === false)
    {{-- rejeitado ou cancelado --}}
    <div class="alert alert-secondary mb-0">
        Este aluguer foi <strong>{{ mb_strtolower($rental->status->label()) }}</strong> e já não está ativo.
    </div>
@else
    <ol class="rental-steps" aria-label="Estado do aluguer">
        @foreach ($steps as $value => $label)
            <li @class(['is-done' => $loop->index < $currentIndex, 'is-current' => $loop->index === $currentIndex])
                @if ($loop->index === $currentIndex) aria-current="step" @endif>
                {{ $loop->index < $currentIndex ? '✓ ' : '' }}{{ $label }}
            </li>
        @endforeach
    </ol>
@endif
