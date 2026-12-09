{{-- Cartão de uma máquina no catálogo. Uso: <x-machine-card :machine="$machine" /> --}}
@props(['machine'])

<div class="card machine-card h-100 overflow-hidden">
    <div class="machine-card__img">
        <img src="{{ $machine->cover_image_url }}" alt="{{ $machine->display_name }}" loading="lazy">
        <x-status-badge :status="$machine->status" />
    </div>
    <div class="card-body d-flex flex-column">
        <span class="small text-uppercase fw-semibold text-success">{{ $machine->equipmentModel->category->type }}</span>
        <h2 class="h6 card-title mb-1">{{ $machine->display_name }}</h2>
        <p class="small text-muted mb-2">📍 {{ $machine->location->name }} · {{ $machine->license_plate }}</p>
        <p class="price-tag mb-3">{{ \App\Support\Format::money($machine->daily_price) }} <small>/ dia</small></p>
        <a href="{{ route('catalog.show', $machine) }}" class="btn btn-primary btn-sm mt-auto">Ver detalhes</a>
    </div>
</div>
