{{--
    Dashboard do cliente (RF20). Elemento A (DashboardStats::forClient).
    Variáveis esperadas (Collection<Rental> com machine.equipmentModel carregado):
      $active   alugueres aprovados/ativos
      $pending  alugueres pendentes
      $past     devolvidos, rejeitados e cancelados
--}}
@extends('layouts.app')

@section('title', 'A minha área')

@section('content')
    <x-page-header :title="'Olá, '.auth()->user()->name" subtitle="Resumo dos seus alugueres">
        <a href="{{ route('catalog.index') }}" class="btn btn-warning">Alugar uma máquina</a>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <x-stat-card label="Em curso" :value="$active->count()" icon="tractor" variant="info" />
        </div>
        <div class="col-sm-4">
            <x-stat-card label="À espera de aprovação" :value="$pending->count()" icon="calendar" variant="wheat" />
        </div>
        <div class="col-sm-4">
            <x-stat-card label="Concluídos" :value="$past->count()" icon="wheat" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Em curso (aprovados e ativos)</div>
                @include('dashboard._rentals-table', ['rentals' => $active, 'empty' => 'Não tem alugueres em curso.'])
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Pendentes</div>
                @include('dashboard._rentals-table', ['rentals' => $pending, 'empty' => 'Não tem pedidos à espera de aprovação.'])
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <span>Histórico</span>
                    @if (Route::has('rentals.index'))
                        <a href="{{ route('rentals.index') }}" class="small">Ver todos</a>
                    @endif
                </div>
                @include('dashboard._rentals-table', ['rentals' => $past->take(10), 'empty' => 'Ainda não tem alugueres concluídos.'])
            </div>
        </div>
    </div>
@endsection
