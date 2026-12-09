{{--
    Token da API (RF21): mostra o access token da sessão Auth0 para usar no Postman. Elemento A.
    Controller: ProfileController@apiToken → view('profile.api-token', ['token' => ?string])
    ($token é null quando AUTH0_ENABLED=false)
--}}
@extends('layouts.app')

@section('title', 'Token da API')

@section('content')
    <x-page-header title="Token da API" subtitle="Para testar a API REST (/api/v1) no Postman ou noutro cliente" />

    <div class="card" style="max-width: 52rem">
        <div class="card-body">
            @if ($token)
                <label for="api-token" class="form-label">Access token (Bearer)</label>
                <div class="input-group mb-3">
                    <textarea id="api-token" class="form-control font-monospace small" rows="5" readonly>{{ $token }}</textarea>
                    <button type="button" class="btn btn-primary" id="copy-token">Copiar</button>
                </div>
                <p class="small text-muted mb-1">Envie-o no cabeçalho de cada pedido:</p>
                <pre class="bg-light p-2 rounded small mb-0"><code>Authorization: Bearer &lt;token&gt;
Accept: application/json</code></pre>
                <p class="small text-muted mt-3 mb-0">O token expira. Se a API responder 401, termine a sessão, entre de novo e copie o novo token.</p>
            @else
                <p class="mb-0 text-muted">Indisponível em modo de teste (Auth0 desligado).</p>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Copia o token para a área de transferência
        document.getElementById('copy-token')?.addEventListener('click', function () {
            navigator.clipboard.writeText(document.getElementById('api-token').value);
            this.textContent = 'Copiado!';
        });
    </script>
@endpush
