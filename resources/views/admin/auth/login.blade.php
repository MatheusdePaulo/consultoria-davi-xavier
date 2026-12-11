<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Entrar · Painel TEAM DXavier</title>
    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">
    @vite(['resources/css/admin.css'])
</head>
<body class="min-h-screen">
    <main class="relative flex min-h-[100dvh] items-center justify-center px-5 py-10 overflow-hidden">
        <div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-1/3 h-[420px] w-[420px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-davi-red/20 blur-[120px]"></div>

        <div class="relative w-full max-w-sm">
            <img src="{{ asset('images/logo.png') }}" alt="TEAM DXavier" class="mx-auto mb-8 h-14 w-auto">

            <div class="adm-card adm-card-accent">
                <h1 class="adm-title">Entrar no painel</h1>
                <p class="adm-muted mt-1 mb-6">Acesso restrito à equipe do Davi.</p>

                <form method="POST" action="{{ route('admin.login.store') }}" class="flex flex-col gap-4">
                    @csrf
                    <x-admin.field name="email" label="E-mail" type="email" autocomplete="username" required autofocus />
                    <x-admin.field name="password" label="Senha" type="password" autocomplete="current-password" required />

                    <label class="flex items-center gap-2 text-sm text-davi-text">
                        <input type="checkbox" name="remember" value="1" @checked(! session()->hasOldInput() || old('remember')) class="h-4 w-4 rounded border-white/20 bg-white/5 accent-davi-red">
                        Manter conectado neste aparelho
                    </label>

                    <button type="submit" class="adm-btn mt-2 w-full h-12 text-base">Entrar</button>
                </form>
            </div>

            <p class="mt-6 text-center text-xs text-davi-silver">
                <a href="{{ route('landing') }}" class="hover:text-white">← Voltar para o site</a>
            </p>
        </div>
    </main>
</body>
</html>
