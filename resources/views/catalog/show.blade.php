@extends('layouts.app')

@section('title', $machine->display_name)

@use('App\Enums\MachineStatus')
@use('App\Support\Format')
@use('Illuminate\Support\Facades\Storage')

@section('content')
    @php
        // URLs das fotografias; sem fotografias, mostra a imagem de exemplo da categoria
        $images = collect($machine->image_paths)->map(fn ($path) => Storage::disk('public')->url($path));
        if ($images->isEmpty()) {
            $images = collect([$machine->cover_image_url]);
        }
    @endphp

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('catalog.index') }}">Máquinas</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $machine->display_name }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        {{-- Galeria de fotografias (carrossel do Bootstrap) --}}
        <div class="col-lg-7">
            <div id="machinePhotos" class="carousel slide bg-white rounded shadow-sm" data-bs-ride="false">
                <div class="carousel-inner rounded">
                    @foreach ($images as $url)
                        <div class="carousel-item @if ($loop->first) active @endif">
                            <img src="{{ $url }}" class="d-block w-100 object-fit-cover" style="height: 380px"
                                 alt="{{ $machine->display_name }} — fotografia {{ $loop->iteration }}">
                        </div>
                    @endforeach
                </div>
                @if ($images->count() > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#machinePhotos" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Anterior</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#machinePhotos" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Seguinte</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Características e pedido --}}
        <div class="col-lg-5">
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <h1 class="h4 mb-1">{{ $machine->display_name }}</h1>
                        <span class="badge text-bg-{{ $machine->status->badge() }}">{{ $machine->status->label() }}</span>
                    </div>
                    <p class="fs-4 fw-bold text-success mb-3">{{ Format::money($machine->daily_price) }} <span class="fs-6 fw-normal text-muted">/ dia</span></p>

                    <dl class="row small mb-0">
                        <dt class="col-5">Categoria</dt>
                        <dd class="col-7">{{ $machine->equipmentModel->category->type }}</dd>
                        <dt class="col-5">Marca</dt>
                        <dd class="col-7">{{ $machine->equipmentModel->brand }}</dd>
                        <dt class="col-5">Modelo</dt>
                        <dd class="col-7">{{ $machine->equipmentModel->model_name }}</dd>
                        <dt class="col-5">Matrícula</dt>
                        <dd class="col-7">{{ $machine->license_plate }}</dd>
                        <dt class="col-5">Localização</dt>
                        <dd class="col-7">{{ $machine->location->name }}</dd>
                    </dl>
                </div>
            </div>

            {{-- Formulário "Adicionar ao carrinho": a rota cart.add é do Elemento C --}}
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6">Pedir esta máquina</h2>

                    @if ($machine->status === MachineStatus::Indisponivel)
                        <p class="text-muted small mb-0">Esta máquina está indisponível de momento.</p>
                    @elseif (Route::has('cart.add'))
                        <form method="POST" action="{{ route('cart.add') }}">
                            @csrf
                            <input type="hidden" name="machine_id" value="{{ $machine->id }}">
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="start_date" class="form-label small">Início</label>
                                    <input type="date" name="start_date" id="start_date" min="{{ today()->toDateString() }}"
                                           class="form-control form-control-sm @error('start_date') is-invalid @enderror"
                                           value="{{ old('start_date', request('start_date')) }}" required>
                                    @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label for="end_date" class="form-label small">Fim</label>
                                    <input type="date" name="end_date" id="end_date" min="{{ today()->toDateString() }}"
                                           class="form-control form-control-sm @error('end_date') is-invalid @enderror"
                                           value="{{ old('end_date', request('end_date')) }}" required>
                                    @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Adicionar ao carrinho</button>
                        </form>
                    @else
                        <p class="text-muted small mb-0">Os pedidos de aluguer estarão disponíveis em breve.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Períodos ocupados (alugueres aprovados/ativos e manutenções), de hoje em diante --}}
    <section class="mt-4">
        <h2 class="h5">Períodos ocupados</h2>
        @if ($blockedPeriods->isEmpty())
            <p class="text-muted">Sem períodos ocupados: a máquina está livre nas próximas datas.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm bg-white shadow-sm">
                    <thead>
                        <tr>
                            <th>De</th>
                            <th>Até</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($blockedPeriods as $period)
                            <tr>
                                <td>{{ Format::date($period['start']) }}</td>
                                <td>{{ Format::date($period['end']) }}</td>
                                <td>{{ $period['reason'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
