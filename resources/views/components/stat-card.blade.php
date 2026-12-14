{{--
    Cartão de número do dashboard (KPI). Uso: <x-stat-card label="Alugueres ativos" :value="12" icon="tractor" variant="wheat" />
    variant: (vazio) verde, wheat amarelo, danger vermelho, info azul.
--}}
@props(['label', 'value', 'icon' => null, 'variant' => null])

<div {{ $attributes->class(['card stat-card h-100', 'stat-card--'.$variant => $variant]) }}>
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <div class="stat-card__value">{{ $value }}</div>
            <div class="stat-card__label">{{ $label }}</div>
        </div>
        @if ($icon)
            <span class="stat-card__icon"><x-icon :name="$icon" :size="26" /></span>
        @endif
    </div>
</div>
