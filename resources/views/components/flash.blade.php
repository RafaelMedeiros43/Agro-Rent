{{--
    Mensagens de sucesso/erro (session flash) e erros de validação.
    :summary="false" esconde a lista de erros de validação, para páginas que os mostram junto aos campos.
--}}
@props(['summary' => true])

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <x-icon name="check" class="flex-shrink-0" />
        <span>{{ session('success') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <x-icon name="alert" class="flex-shrink-0" />
        <span>{{ session('error') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
@endif

@if ($summary && $errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Verifique os dados introduzidos:</strong>
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
