@extends('layouts.app')

@section('title', 'Início')

@section('content')
    <div class="p-5 mb-4 bg-white rounded-3 shadow-sm">
        <div class="container-fluid py-3">
            <h1 class="display-5 fw-bold">Máquinas agrícolas quando precisa delas</h1>
            <p class="col-lg-8 fs-5 text-muted">
                Tratores, ceifeiras-debulhadoras, pulverizadores e muito mais. Consulte a disponibilidade,
                escolha as datas e faça o seu pedido de aluguer online.
            </p>
            {{-- Elemento B: trocar '#' por route('catalog.index') quando o catálogo existir --}}
            <a class="btn btn-success btn-lg" href="#">Ver catálogo</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <h2 class="h5">1. Escolha</h2>
            <p class="text-muted">Pesquise por categoria, marca, localização, preço e datas disponíveis.</p>
        </div>
        <div class="col-md-4">
            <h2 class="h5">2. Peça</h2>
            <p class="text-muted">Junte uma ou mais máquinas ao carrinho e submeta o pedido.</p>
        </div>
        <div class="col-md-4">
            <h2 class="h5">3. Levante</h2>
            <p class="text-muted">Após aprovação e pagamento, levante a máquina na localização indicada.</p>
        </div>
    </div>
@endsection
