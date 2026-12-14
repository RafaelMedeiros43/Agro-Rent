@extends('layouts.app')

@section('title', 'Token da API')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h1 class="h3 mb-3">Token da API</h1>
            <p class="text-muted">
                Use este token para aceder à API da AgroRent (<code>/api/v1/...</code>), no cabeçalho
                <code>Authorization: Bearer &lt;token&gt;</code>.
            </p>

            {{-- O token em texto só aparece logo depois de ser gerado --}}
            @if (session('token'))
                <div class="alert alert-warning">
                    <strong>Copie o token agora:</strong> por segurança não volta a ser mostrado.
                    <input type="text" class="form-control font-monospace mt-2" value="{{ session('token') }}" readonly
                           onclick="this.select()" aria-label="Token da API">
                </div>
            @endif

            <div class="card shadow-sm">
                <div class="card-body">
                    @if ($current)
                        <p class="mb-1">Tem um token ativo, criado em {{ $current->created_at->format('d/m/Y H:i') }}.</p>
                        <p class="small text-muted">
                            Último uso: {{ $current->last_used_at ? $current->last_used_at->format('d/m/Y H:i') : 'nunca' }}
                        </p>
                    @else
                        <p>Ainda não gerou nenhum token.</p>
                    @endif

                    <div class="d-flex gap-2">
                        <form method="POST" action="{{ route('api-token.store') }}">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                {{ $current ? 'Gerar novo token (substitui o atual)' : 'Gerar token' }}
                            </button>
                        </form>

                        @if ($current)
                            <form method="POST" action="{{ route('api-token.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">Revogar</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
