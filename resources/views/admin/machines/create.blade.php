@extends('layouts.app')

@section('title', 'Nova máquina')

@section('content')
    <h1 class="h3 mb-3">Nova máquina</h1>

    {{-- enctype multipart: necessário para enviar ficheiros --}}
    <form method="POST" action="{{ route('admin.machines.store') }}" enctype="multipart/form-data"
          class="card card-body shadow-sm" style="max-width: 50rem">
        @csrf
        @include('admin.machines._form')

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">Criar</button>
            <a href="{{ route('admin.machines.index') }}" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
@endsection
