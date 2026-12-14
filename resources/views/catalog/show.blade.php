@extends('layouts.app')

@section('title', $machine->display_name)

@use('App\Enums\MachineStatus')
@use('App\Support\Format')
@use('Illuminate\Support\Facades\Storage')

{{-- Os erros das datas aparecem junto aos campos (não na lista do topo) --}}
@section('inline-errors', true)

@section('content')
    @php
        // URLs das fotografias; sem fotografias, mostra a imagem de exemplo da categoria
        $images = collect($machine->image_paths)->map(fn ($path) => Storage::disk('public')->url($path));
        if ($images->isEmpty()) {
            $images = collect([$machine->cover_image_url]);
        }
        $hasPhoto = ! empty($machine->image_paths);
        $loginUrl = Route::has('login') ? route('login') : url('/login');
        // Datas a mostrar nos campos: o que foi escrito (se houve erro) ou as do link
        $startValue = old('start_date', $stay['query']['start_date'] ?? request('start_date'));
        $endValue = old('end_date', $stay['query']['end_date'] ?? request('end_date'));
    @endphp

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            {{-- Volta à pesquisa de onde o cliente veio, com os mesmos filtros --}}
            <li class="breadcrumb-item"><a href="{{ $backUrl }}">Catálogo</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $machine->display_name }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        {{--
            Galeria de fotografias (carrossel do Bootstrap).
            No telemóvel fica depois do pedido (order-2), para "Pedir esta máquina" aparecer logo.
            Sem fotografias reais, a imagem de exemplo é mais pequena e não aparece no telemóvel.
        --}}
        @if (! $hasPhoto)
            <div class="col-lg-7 order-2 order-lg-1 d-none d-lg-block">
                <img src="{{ $images->first() }}" class="d-block w-100 object-fit-cover rounded shadow-sm machine-photo machine-photo--placeholder" alt="">
            </div>
        @else
            <div class="col-lg-7 order-2 order-lg-1">
                <div id="machinePhotos" class="carousel slide bg-white rounded shadow-sm" data-bs-ride="false">
                    <div class="carousel-inner rounded">
                        @foreach ($images as $url)
                            <div class="carousel-item @if ($loop->first) active @endif">
                                <img src="{{ $url }}" class="d-block w-100 object-fit-cover machine-photo"
                                     alt="{{ $machine->display_name.' — fotografia '.$loop->iteration }}">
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
        @endif

        {{-- Características e pedido (no telemóvel vem primeiro) --}}
        <div class="col-lg-5 order-1 order-lg-2">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <h1 class="h4 mb-1">{{ $machine->display_name }}</h1>
                        {{--
                            Com datas: livre/ocupada nessas datas.
                            Sem datas: "Ocupada até ..." se houver um aluguer ou manutenção hoje; senão o estado da máquina
                        --}}
                        @if ($stay)
                            <span class="badge {{ $conflict ? 'text-bg-danger' : 'text-bg-success' }}">
                                {{ $conflict ? 'Ocupada nestas datas' : 'Livre nestas datas' }}
                            </span>
                        @elseif ($busyUntil && $machine->status !== MachineStatus::Indisponivel)
                            <span class="badge text-bg-danger">Ocupada até {{ Format::date($busyUntil) }}</span>
                        @else
                            <x-status-badge :status="$machine->status" />
                        @endif
                    </div>
                    <p class="price-tag fs-4 mb-3">{{ Format::money($machine->daily_price) }} <small>/ dia</small></p>

                    <dl class="row mb-0">
                        <dt class="col-5">Onde levantar</dt>
                        <dd class="col-7 d-flex align-items-start gap-1"><x-icon name="map-pin" :size="18" class="mt-1" />{{ $machine->location->label }}</dd>
                        <dt class="col-5">Categoria</dt>
                        <dd class="col-7">{{ $machine->equipmentModel->category->type }}</dd>
                        <dt class="col-5">Marca e modelo</dt>
                        <dd class="col-7">{{ $machine->equipmentModel->brand }} {{ $machine->equipmentModel->model_name }}</dd>

                    </dl>
                    @if ($machine->equipmentModel->category->description)
                        <p class="text-body-secondary text-pretty mt-3 mb-0">{{ $machine->equipmentModel->category->description }}</p>
                    @endif
                </div>
            </div>

            <div class="card" id="pedir">
                <div class="card-body">
                    <h2 class="h5">Pedir esta máquina</h2>

                    {{-- Em manutenção: só com uma manutenção registada a decorrer, e diz até quando --}}
                    @if ($machine->status === MachineStatus::Manutencao && $currentMaintenance)
                        <div class="request-note request-note--warning mb-3" role="note">
                            <x-icon name="wrench" class="mt-1" />
                            <div>
                                <strong>Em manutenção até {{ Format::date($currentMaintenance->end_date) }}.</strong>
                                Pode pedi-la para depois dessa data.
                            </div>
                        </div>
                    @endif

                    @if ($machine->status === MachineStatus::Indisponivel)
                        <p class="text-body-secondary mb-0">Esta máquina está indisponível de momento.</p>
                    @else
                        {{-- 1.º passo: escolher as datas e ver o preço e a disponibilidade (GET, sem login) --}}
                        <form method="GET" action="{{ route('catalog.show', $machine) }}#pedir" class="mb-3">
                            {{-- Calendário com os dias ocupados a cinzento; preenche os campos De / Até --}}
                            @include('catalog._calendar')

                            <div class="row g-2 mb-2">
                                <div class="col-sm-6">
                                    <label for="start_date" class="form-label">De</label>
                                    <input type="date" name="start_date" id="start_date" min="{{ $minDate }}"
                                           class="form-control js-start-date @error('start_date') is-invalid @enderror"
                                           value="{{ $startValue }}" required
                                           @error('start_date') aria-invalid="true" aria-describedby="start_date_error" @enderror>
                                    @error('start_date') <div class="invalid-feedback" id="start_date_error">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-6">
                                    <label for="end_date" class="form-label">Até</label>
                                    <input type="date" name="end_date" id="end_date" min="{{ $startValue ?: $minDate }}"
                                           class="form-control js-end-date @error('end_date') is-invalid @enderror"
                                           value="{{ $endValue }}" required
                                           @error('end_date') aria-invalid="true" aria-describedby="end_date_error" @enderror>
                                    @error('end_date') <div class="invalid-feedback" id="end_date_error">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <button type="submit" class="btn {{ $stay ? 'btn-outline-primary' : 'btn-primary' }} w-100">
                                {{ $stay ? 'Mudar datas' : 'Ver preço e disponibilidade' }}
                            </button>
                            @if ($startValue || $endValue)
                                {{-- Volta à página sem datas --}}
                                <a href="{{ route('catalog.show', $machine) }}" class="d-inline-block mt-2">Limpar datas</a>
                            @endif
                        </form>

                        {{-- Ocupada hoje e sem datas escolhidas: diz logo quando volta a estar livre --}}
                        @if (! $stay && $busyUntil && $nextFreeDate)
                            <p class="next-free mb-3">Próxima data livre: <strong>{{ Format::date($nextFreeDate) }}</strong></p>
                        @endif

                        @if ($conflict)
                            {{-- Datas ocupadas: explica porquê e não deixa pedir --}}
                            <div class="request-note request-note--danger" role="alert">
                                <x-icon name="alert" class="mt-1" />
                                <div>
                                    <strong>{{ $conflict }}</strong>
                                    Escolha outras datas; os dias ocupados estão a cinzento no calendário.
                                    @if ($nextFreeDate)
                                        <p class="next-free mb-0 mt-2">Primeira data livre: <strong>{{ Format::date($nextFreeDate) }}</strong></p>
                                    @endif
                                    @if ($otherMachinesUrl)
                                        <a href="{{ $otherMachinesUrl }}" class="d-inline-block mt-2">Ver outras máquinas livres nestas datas</a>
                                    @endif
                                </div>
                            </div>
                        @elseif ($total)
                            {{-- Datas livres: total (dias × preço por dia) e o pedido --}}
                            <div class="rental-quote mb-3">
                                <span>{{ $stay['days'] }} {{ $stay['days'] === 1 ? 'dia' : 'dias' }} × {{ Format::money($machine->daily_price) }}</span>
                                <strong>{{ Format::money($total) }}</strong>
                            </div>

                            @guest
                                <a href="{{ $loginUrl }}" class="btn btn-warning btn-lg w-100">Entrar para pedir</a>
                                <p class="form-text mb-0 mt-2">Precisa de uma conta grátis para pedir. Primeiro paga, depois levanta a máquina em {{ $machine->location->name }}.</p>
                            @else
                                {{-- 2.º passo: adicionar ao carrinho (rota cart.add do Elemento C) --}}
                                @if (Route::has('cart.add'))
                                    <form method="POST" action="{{ route('cart.add') }}">
                                        @csrf
                                        <input type="hidden" name="machine_id" value="{{ $machine->id }}">
                                        <input type="hidden" name="start_date" value="{{ $stay['query']['start_date'] }}">
                                        <input type="hidden" name="end_date" value="{{ $stay['query']['end_date'] }}">
                                        <button type="submit" class="btn btn-primary btn-lg w-100 d-flex align-items-center justify-content-center gap-2">
                                            <x-icon name="cart" /> Adicionar ao carrinho
                                        </button>
                                    </form>
                                    <p class="form-text mb-0 mt-2">Primeiro paga, depois levanta a máquina em {{ $machine->location->name }}.</p>
                                @else
                                    <p class="text-body-secondary mb-0">Os pedidos de aluguer estarão disponíveis em breve.</p>
                                @endif
                            @endguest
                        @else
                            <p class="form-text mb-0">Escolha as duas datas para ver o preço total e se a máquina está livre.</p>
                        @endif
                    @endif

                    {{-- Os mesmos períodos em lista (leitores de ecrã, sem JavaScript), dentro de um <details> fechado.
                         Abre sozinho quando as datas escolhidas coincidem com um período ocupado. --}}
                    @if ($blockedPeriods->isNotEmpty() && $machine->status !== MachineStatus::Indisponivel)
                        <details class="busy-periods mt-4" id="periodos-ocupados" @if ($conflict) open @endif>
                            <summary>Ver as datas ocupadas em lista</summary>
                            <ul class="list-unstyled mb-0 mt-2">
                                @foreach ($blockedPeriods as $period)
                                    <li class="busy-periods__item @if ($period['overlaps']) is-overlap @endif">
                                        <span>{{ Format::date($period['start']) }} – {{ Format::date($period['end']) }}</span>
                                        <span>
                                            {{ $period['reason'] }}
                                            @if ($period['overlaps'])
                                                <strong class="ms-1">· coincide com as suas datas</strong>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

