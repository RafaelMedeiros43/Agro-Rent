{{--
    Lista de utilizadores (RF04). Elemento A.
    Variáveis: $users (paginator, com role carregado), $search (?string)
--}}
@extends('layouts.app')

@section('title', 'Utilizadores')

@section('content')
    <x-page-header title="Utilizadores" subtitle="Clientes e administradores">
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary">Novo utilizador</a>
    </x-page-header>

    <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 mb-3">
        <div class="col-sm-8 col-md-6">
            <input type="search" name="search" class="form-control" placeholder="Pesquisar por nome, email ou NIF…" value="{{ $search ?? '' }}" aria-label="Pesquisar utilizadores">
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Pesquisar</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Limpar</a>
        </div>
    </form>

    @if ($users->isEmpty())
        <x-empty-state icon="user" message="Nenhum utilizador encontrado." />
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle bg-white">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>NIF</th>
                        <th>Papel</th>
                        <th>Perfil</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td class="fw-semibold">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->nif ?: '—' }}</td>
                            <td>
                                <span class="badge {{ $user->isAdmin() ? 'text-bg-warning' : 'text-bg-light border' }}">
                                    {{ $user->isAdmin() ? 'Administrador' : 'Cliente' }}
                                </span>
                            </td>
                            <td>
                                @if ($user->hasCompletedProfile())
                                    <span class="badge text-bg-success">Completo</span>
                                @else
                                    <span class="badge text-bg-secondary" title="Falta morada, telefone ou NIF">Incompleto</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-secondary">Ver</a>
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $users->links('pagination::bootstrap-5') }}
    @endif
@endsection
