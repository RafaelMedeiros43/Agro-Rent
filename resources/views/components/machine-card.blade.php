{{-- Cartão de uma máquina no catálogo. Uso: <x-machine-card :machine="$machine" /> --}}
@props(['machine'])

<div class="card h-100 shadow-sm">
    <img src="{{ $machine->cover_image_url }}" class="card-img-top object-fit-cover" style="height: 180px"
         alt="{{ $machine->display_name }}" loading="lazy">
    <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-1">
            <span class="small text-muted">{{ $machine->equipmentModel->category->type }}</span>
            <span class="badge text-bg-{{ $machine->status->badge() }}">{{ $machine->status->label() }}</span>
        </div>
        <h2 class="h6 card-title mb-1">{{ $machine->display_name }}</h2>
        <p class="small text-muted mb-2">{{ $machine->license_plate }} · {{ $machine->location->name }}</p>
        <p class="fw-bold mb-3">{{ \App\Support\Format::money($machine->daily_price) }} <span class="fw-normal small text-muted">/ dia</span></p>
        <a href="{{ route('catalog.show', $machine) }}" class="btn btn-outline-success btn-sm mt-auto">Ver detalhes</a>
    </div>
</div>
