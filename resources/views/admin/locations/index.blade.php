@extends('layouts.app')

@section('title', 'Localizações')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Localizações</h1>
        <a href="{{ route('admin.locations.create') }}" class="btn btn-success">Nova localização</a>
    </div>

    @if ($locations->isEmpty())
        <div class="alert alert-info">Ainda não há localizações.</div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white shadow-sm">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th class="text-end">Máquinas</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($locations as $location)
                        <tr>
                            <td class="fw-semibold">{{ $location->name }}</td>
                            <td class="text-end">{{ $location->machines_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.locations.edit', $location) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" class="d-inline"
                                      onsubmit="return confirm('Remover este registo?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $locations->links('pagination::bootstrap-5') }}
    @endif
@endsection
