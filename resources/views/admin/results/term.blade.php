<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Termo de autorização de imagem · {{ $name }}</title>
    {{-- Página própria para impressão (fundo branco, sem o layout do painel). --}}
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111; background: #fff; max-width: 720px; margin: 40px auto; padding: 0 24px; line-height: 1.6; }
        h1 { font-size: 20px; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 4px; }
        .muted { color: #555; font-size: 13px; }
        .text { white-space: pre-line; margin: 28px 0; font-size: 15px; }
        .sign { margin-top: 64px; display: grid; gap: 40px; }
        .line { border-top: 1px solid #111; padding-top: 6px; font-size: 13px; }
        .actions { margin-bottom: 24px; }
        .actions button { padding: 10px 20px; border-radius: 999px; border: 0; background: #E10600; color: #fff; font-weight: bold; cursor: pointer; }
        @media print { .actions { display: none; } body { margin: 0 auto; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Imprimir</button></div>

    <h1>Termo de autorização de uso de imagem</h1>
    <p class="muted">{{ $company }} · Referência: antes/depois nº {{ $result->id }}</p>

    <div class="text">{{ $text }}</div>

    <div class="sign">
        <div class="line">Assinatura de {{ $name }}</div>
        <div class="line">CPF</div>
        <div class="line">Local e data</div>
    </div>
</body>
</html>
