@extends('layouts.app')

@section('title', 'Editar máquina')

@section('content')
    <h1 class="h3 mb-3">Editar máquina {{ $machine->license_plate }}</h1>

    <form method="POST" action="{{ route('admin.machines.update', $machine) }}" enctype="multipart/form-data"
          class="card card-body shadow-sm" style="max-width: 50rem">
        @csrf
        @method('PUT')

        {{-- Fotografias atuais: marcar as que se querem apagar --}}
        @if (! empty($machine->image_paths))
            <p class="form-label mb-2">Fotografias atuais <span class="text-muted small">(marque as que quer remover)</span></p>
            <div class="row row-cols-2 row-cols-md-4 g-2 mb-3">
                @foreach ($machine->image_paths as $path)
                    <div class="col">
                        <label class="d-block border rounded p-1 bg-light">
                            <img src="{{ Storage::disk('public')->url($path) }}" class="w-100 object-fit-cover rounded" style="height: 100px"
                                 alt="Fotografia {{ $loop->iteration }}">
                            <span class="form-check mt-1 small">
                                <input type="checkbox" name="remove_photos[]" value="{{ $path }}" class="form-check-input"
                                       @checked(in_array($path, old('remove_photos', [])))>
                                <span class="form-check-label">Remover</span>
                            </span>
                        </label>
                    </div>
                @endforeach
            </div>
        @endif

        @include('admin.machines._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Guardar</button>
            <a href="{{ route('admin.machines.show', $machine) }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
