@extends('layouts.app')

@section('title', 'Categorias')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Categorias</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-success">Nova categoria</a>
    </div>

    @if ($categories->isEmpty())
        <div class="alert alert-info">Ainda não há categorias.</div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white shadow-sm">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Tipo</th>
                        <th>Descrição</th>
                        <th class="text-end">Modelos</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->type }}</td>
                            <td><span class="badge {{ $category->is_accessory ? 'text-bg-warning' : 'text-bg-success' }}">{{ $category->is_accessory ? 'Acessório' : 'Máquina' }}</span></td>
                            <td class="text-muted small">{{ $category->description }}</td>
                            <td class="text-end">{{ $category->equipment_models_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline"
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

        {{ $categories->links('pagination::bootstrap-5') }}
    @endif
@endsection
