<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Painel') · TEAM DXavier</title>
    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">
    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>
{{-- Mobile-first: no celular o menu abre como gaveta (botão ☰); a partir de lg fica fixo à esquerda. --}}
<body class="min-h-screen" x-data="{ menu: false }" @keydown.escape.window="menu = false">

@php
    $user = auth()->user();
    $navigation = [
        ['label' => 'Visão geral', 'route' => 'admin.dashboard', 'icon' => 'M4 13h6V4H4v9Zm0 7h6v-5H4v5Zm10 0h6v-9h-6v9Zm0-16v5h6V4h-6Z'],
        ['label' => 'Leads & FUP', 'route' => 'admin.leads.index', 'match' => 'admin.leads.*', 'icon' => 'M16 11a4 4 0 1 0-8 0M3 20a7 7 0 0 1 18 0'],
        ['label' => 'Registro do dia', 'route' => 'admin.daily-entries.edit', 'match' => 'admin.daily-entries.*', 'icon' => 'M7 3v3m10-3v3M4 9h16M5 5h14v15H5z'],
        ['label' => 'Assistente de vendas', 'route' => 'admin.assistant.show', 'match' => 'admin.assistant.*', 'icon' => 'M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3Zm6 11 .9 2.1L21 17l-2.1.9L18 20l-.9-2.1L15 17l2.1-.9L18 14ZM6 15l.7 1.6 1.6.7-1.6.7L6 19.6l-.7-1.6-1.6-.7 1.6-.7L6 15Z'],
        ['label' => 'Automação', 'route' => 'admin.automation.edit', 'match' => 'admin.automation.*', 'can' => 'manage-settings', 'icon' => 'M13 3 4 14h7l-1 7 9-11h-7l1-7Z'],
        ['label' => 'Alunos', 'route' => 'admin.students.index', 'match' => 'admin.students.*', 'icon' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 14 0'],
        ['label' => 'Resultados', 'route' => 'admin.results.index', 'match' => 'admin.results.*', 'icon' => 'M4 5h16v14H4zM4 15l5-5 4 4 3-3 4 4'],
        ['label' => 'Marketing', 'route' => 'admin.marketing.index', 'match' => 'admin.marketing.*', 'icon' => 'M3 11v2l13 5V6L3 11Zm13-5 4-2v16l-4-2'],
        ['label' => 'Avaliações', 'route' => 'admin.reviews.index', 'match' => 'admin.reviews.*', 'icon' => 'm12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9L12 3Z'],
        ['label' => 'Chatbot', 'route' => 'admin.chatbot.edit', 'match' => 'admin.chatbot.*', 'can' => 'manage-settings', 'icon' => 'M4 5h16v11H8l-4 4V5Z'],
        ['label' => 'Conteúdo do site', 'route' => 'admin.site.edit', 'match' => 'admin.site.*', 'can' => 'manage-settings', 'icon' => 'M4 4h16v16H4zM4 9h16M9 9v11'],
    ];
    $ownerNavigation = [
        ['label' => 'Usuários', 'route' => 'admin.users.index', 'match' => 'admin.users.*', 'can' => 'viewAny', 'arg' => \App\Models\User::class, 'icon' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 10a7 7 0 0 1 14 0M17 11a3 3 0 1 0 0-6M22 21a6 6 0 0 0-4-5.7'],
        ['label' => 'Configurações', 'route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'can' => 'manage-settings', 'icon' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-3a7.4 7.4 0 0 0-.1-1.3l2-1.6-2-3.4-2.4 1a7.6 7.6 0 0 0-2.2-1.3L14.3 3h-4l-.4 2.4a7.6 7.6 0 0 0-2.2 1.3l-2.4-1-2 3.4 2 1.6a7.4 7.4 0 0 0 0 2.6l-2 1.6 2 3.4 2.4-1a7.6 7.6 0 0 0 2.2 1.3l.4 2.4h4l.4-2.4a7.6 7.6 0 0 0 2.2-1.3l2.4 1 2-3.4-2-1.6c.1-.4.1-.9.1-1.3Z'],
        ['label' => 'Pedidos LGPD', 'route' => 'admin.privacy.index', 'match' => 'admin.privacy.*', 'can' => 'handle-data-requests', 'badge' => $user->isOwner() ? \App\Domain\Privacy\Models\DataRequest::query()->open()->count() : 0, 'icon' => 'M12 3 5 6v5c0 4.4 3 8.3 7 9.5 4-1.2 7-5.1 7-9.5V6l-7-3Zm-3 9 2 2 4-4'],
        ['label' => 'Auditoria', 'route' => 'admin.audit.index', 'match' => 'admin.audit.*', 'can' => 'view-audit-log', 'icon' => 'M9 4h6l1 2h3v15H5V6h3l1-2Zm-1 9 3 3 5-6'],
    ];
@endphp

    {{-- Barra do topo (celular / tablet) --}}
    <header class="lg:hidden sticky top-0 z-30 flex items-center gap-3 h-16 px-4 border-b border-white/10 bg-black/90 backdrop-blur">
        <button type="button" @click="menu = true" class="flex items-center justify-center w-10 h-10 -ml-1 rounded-full hover:bg-white/10" aria-label="Abrir menu" :aria-expanded="menu">
            <svg viewBox="0 0 24 24" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <a href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/logo.png') }}" alt="TEAM DXavier" class="h-8 w-auto"></a>
        <span class="ml-auto truncate text-xs text-davi-silver">{{ $user->name }}</span>
    </header>

    {{-- Fundo escuro da gaveta (celular) --}}
    <div x-cloak x-show="menu" x-transition.opacity @click="menu = false" class="lg:hidden fixed inset-0 z-40 bg-black/70"></div>

    {{-- Menu lateral --}}
    <aside :class="menu ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col border-r border-white/10 bg-[#070707] transition-transform duration-200 lg:translate-x-0">
        <div class="flex items-center justify-between h-16 lg:h-20 px-5 border-b border-white/10">
            <a href="{{ route('admin.dashboard') }}"><img src="{{ asset('images/logo.png') }}" alt="TEAM DXavier" class="h-9 w-auto"></a>
            <button type="button" @click="menu = false" class="lg:hidden flex items-center justify-center w-9 h-9 rounded-full hover:bg-white/10" aria-label="Fechar menu">
                <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-4 flex flex-col gap-1" aria-label="Menu do painel">
            @foreach ($navigation as $item)
                @continue(isset($item['can']) && ! $user->can($item['can']))
                <x-admin.nav-link :href="isset($item['route']) ? route($item['route']) : null" :active="isset($item['route']) && request()->routeIs($item['match'] ?? $item['route'])" :soon="$item['soon'] ?? null">
                    <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                    {{ $item['label'] }}
                </x-admin.nav-link>
            @endforeach

            @if ($user->isOwner())
                <p class="mt-5 mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-davi-silver">Administração</p>
                @foreach ($ownerNavigation as $item)
                    @can($item['can'], $item['arg'] ?? null)
                        <x-admin.nav-link :href="route($item['route'])" :active="request()->routeIs($item['match'])">
                            <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                            {{ $item['label'] }}
                            @if ($item['badge'] ?? 0)
                                <span class="ml-auto rounded-full bg-davi-red px-2 py-0.5 text-[11px] font-bold text-white" title="Pedidos em aberto">{{ $item['badge'] }}</span>
                            @endif
                        </x-admin.nav-link>
                    @endcan
                @endforeach
            @endif
        </nav>

        <div class="border-t border-white/10 p-3 flex flex-col gap-1">
            <x-admin.nav-link :href="route('admin.account.edit')" :active="request()->routeIs('admin.account.*')">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-davi-red/25 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="min-w-0">
                    <span class="block truncate text-white">{{ $user->name }}</span>
                    <span class="block text-xs text-davi-silver">{{ $user->role->label() }}</span>
                </span>
            </x-admin.nav-link>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="adm-nav-link w-full">
                    <svg viewBox="0 0 24 24" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>
                    Sair
                </button>
            </form>
        </div>
    </aside>

    {{-- Largura fluida: no desktop o conteúdo ocupa a tela toda (limite só em monitores muito largos). --}}
    <main class="lg:pl-72">
        <div class="mx-auto w-full max-w-[2000px] px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:py-8 2xl:px-12">
            <x-admin.flash />
            @yield('content')
        </div>
    </main>
</body>
</html>
