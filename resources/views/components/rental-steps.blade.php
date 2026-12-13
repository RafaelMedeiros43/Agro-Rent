{{-- Percurso de um aluguer. O passo atual fica destacado. --}}
@props(['rental'])

@use('App\Enums\RentalStatus')

@php
    $passos = [RentalStatus::Pendente, RentalStatus::Aprovado, RentalStatus::Ativo, RentalStatus::Devolvido];
@endphp

@if (in_array($rental->status, $passos, true))
    <ul class="list-group list-group-horizontal-md text-center mb-4" aria-label="Estado do aluguer">
        @foreach ($passos as $passo)
            <li @class(['list-group-item flex-fill', 'active' => $rental->status === $passo])>{{ $passo->label() }}</li>
        @endforeach
    </ul>
@else
    <div class="alert alert-secondary">Este aluguer foi {{ mb_strtolower($rental->status->label()) }}.</div>
@endif
