{{-- Páginas de erro: CSS embutido (sem Vite/banco), para aparecerem mesmo se algo estiver quebrado. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title') · TEAM DXavier</title>
    <style>
        *{box-sizing:border-box}html,body{margin:0;height:100%}
        body{display:flex;align-items:center;justify-content:center;padding:24px;background:#000;color:#D6D6D6;font-family:Poppins,system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center}
        .code{font-size:13px;letter-spacing:.3em;color:#E10600;font-weight:600}
        h1{margin:10px 0 12px;color:#fff;font-size:clamp(28px,6vw,44px);line-height:1.1;text-transform:uppercase;font-weight:800}
        p{margin:0 auto 28px;max-width:440px;line-height:1.6;color:#9EA3A9}
        a{display:inline-block;padding:14px 32px;border-radius:999px;background:#E10600;color:#fff;font-weight:700;text-decoration:none}
        a:hover{filter:brightness(1.1)}
    </style>
</head>
<body>
    <main>
        <div class="code">ERRO @yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        @php($toPanel = request()->is('painel', 'painel/*'))
        <a href="{{ $toPanel ? url('/painel') : url('/site') }}">{{ $toPanel ? 'Voltar para o painel' : 'Voltar para o site' }}</a>
    </main>
</body>
</html>
