{{-- Carrinho (RF10): $items (linhas com máquina, datas, dias e preço) e $total --}}
@extends('layouts.app')

@section('title', 'Carrinho')

@use('App\Support\Format')

@section('content')
    <x-page-header title="Carrinho" subtitle="Escolha as máquinas e faça um só pedido" />

    @if ($items->isEmpty())
        <x-empty-state icon="cart" message="O carrinho está vazio.">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary">Ver máquinas</a>
        </x-empty-state>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                @foreach ($items as $item)
                    <div class="card mb-3">
                        <div class="card-body row g-3 align-items-center">
                            <div class="col-sm-3">
                                <img src="{{ $item['machine']->cover_image_url }}" alt="{{ $item['machine']->display_name }}" class="img-fluid rounded">
                            </div>
                            <div class="col-sm-6">
                                <h2 class="h6 mb-1">{{ $item['machine']->display_name }}</h2>
                                <div class="small text-muted">{{ $item['machine']->location->name }}</div>
                                <div class="small">{{ Format::date($item['start_date']) }} a {{ Format::date($item['end_date']) }}</div>
                                <div class="small">{{ $item['days'] }} dia(s) × {{ Format::money($item['machine']->daily_price) }}</div>
                            </div>
                            <div class="col-sm-3 text-sm-end">
                                <div class="fw-bold mb-2">{{ Format::money($item['price']) }}</div>
                                <form method="POST" action="{{ route('cart.remove', $item['index']) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Remover</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
                <a href="{{ route('catalog.index') }}">Adicionar mais máquinas</a>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5">Total: {{ Format::money($total) }}</h2>
                        <p class="small text-muted">{{ $items->count() }} máquina(s). Cada uma é aprovada pelo administrador.</p>
                        <form method="POST" action="{{ route('cart.submit') }}">
                            @csrf
                            <button class="btn btn-warning w-100">Submeter pedido</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
