@extends('layouts.app')

@section('title', 'Modelos')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Modelos de equipamento</h1>
        <a href="{{ route('admin.equipment-models.create') }}" class="btn btn-success">Novo modelo</a>
    </div>

    @if ($equipmentModels->isEmpty())
        <div class="alert alert-info">Ainda não há modelos.</div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white shadow-sm">
                <thead>
                    <tr>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Categoria</th>
                        <th class="text-end">Máquinas</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($equipmentModels as $equipmentModel)
                        <tr>
                            <td class="fw-semibold">{{ $equipmentModel->brand }}</td>
                            <td>{{ $equipmentModel->model_name }}</td>
                            <td>{{ $equipmentModel->category->type }}</td>
                            <td class="text-end">{{ $equipmentModel->machines_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.equipment-models.edit', $equipmentModel) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                <form method="POST" action="{{ route('admin.equipment-models.destroy', $equipmentModel) }}" class="d-inline"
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

        {{ $equipmentModels->links('pagination::bootstrap-5') }}
    @endif
@endsection
