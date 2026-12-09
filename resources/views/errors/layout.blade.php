{{--
    Base das páginas de erro. Não usa o layout principal nem a base de dados,
    para funcionar mesmo quando algo correu mal (ex.: erro 500).
--}}
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/scss/app.scss'])
</head>
<body class="d-flex align-items-center min-vh-100">
    <main class="container text-center py-5">
        <img src="{{ asset('images/logo.svg') }}" width="72" height="72" alt="AgroRent" class="mb-3">
        <div class="error-code">@yield('code')</div>
        <h1 class="h3 mt-2">@yield('title')</h1>
        <p class="text-muted">@yield('message')</p>
        <a href="{{ url('/') }}" class="btn btn-primary">Voltar ao início</a>
    </main>
</body>
</html>
