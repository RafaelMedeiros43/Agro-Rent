{{--
    Carrinho (RF10). Elemento C.
    Variáveis esperadas:
      $items  Collection de arrays, um por linha do carrinho:
              ['index' => int, 'machine' => Machine (com equipmentModel e location), 'start_date' => Carbon,
               'end_date' => Carbon, 'days' => int, 'price' => string]
      $total  string  (soma dos preços)
    Rotas: DELETE route('cart.remove', $index), POST route('cart.submit')
--}}
@extends('layouts.app')

@section('title', 'Carrinho')

@use('App\Support\Format')

@section('content')
    <x-page-header title="Carrinho" subtitle="Cada máquina tem as suas datas. O pedido é submetido de uma vez." />

    @if ($items->isEmpty())
        <x-empty-state icon="🛒" message="O carrinho está vazio.">
            <a href="{{ route('catalog.index') }}" class="btn btn-primary">Ver máquinas</a>
        </x-empty-state>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <ul class="list-group list-group-flush">
                        @foreach ($items as $item)
                            <li class="list-group-item py-3">
                                <div class="d-flex gap-3 align-items-center">
                                    <img src="{{ $item['machine']->cover_image_url }}" alt="" width="96" height="72"
                                         class="rounded object-fit-cover flex-shrink-0">
                                    <div class="flex-grow-1">
                                        <a href="{{ route('catalog.show', $item['machine']) }}" class="fw-semibold">{{ $item['machine']->display_name }}</a>
                                        <div class="small text-muted">📍 {{ $item['machine']->location->name }} · {{ $item['machine']->license_plate }}</div>
                                        <div class="small">
                                            📅 {{ Format::date($item['start_date']) }} – {{ Format::date($item['end_date']) }}
                                            · {{ $item['days'] }} {{ $item['days'] === 1 ? 'dia' : 'dias' }}
                                            × {{ Format::money($item['machine']->daily_price) }}
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="price-tag">{{ Format::money($item['price']) }}</div>
                                        <form method="POST" action="{{ route('cart.remove', $item['index']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link btn-sm text-danger p-0">Remover</button>
                                        </form>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <a href="{{ route('catalog.index') }}" class="btn btn-link mt-2">← Juntar mais máquinas</a>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">Resumo do pedido</div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Máquinas</span>
                            <span>{{ $items->count() }}</span>
                        </div>
                        <div class="d-flex justify-content-between fs-5 mb-3">
                            <strong>Total</strong>
                            <strong class="price-tag">{{ Format::money($total) }}</strong>
                        </div>
                        <form method="POST" action="{{ route('cart.submit') }}">
                            @csrf
                            <button type="submit" class="btn btn-warning w-100 btn-lg">Submeter pedido</button>
                        </form>
                        <p class="small text-muted mt-3 mb-0">
                            O pedido fica pendente até o administrador aprovar cada máquina.
                            Depois de pago, pode levantar as máquinas.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
