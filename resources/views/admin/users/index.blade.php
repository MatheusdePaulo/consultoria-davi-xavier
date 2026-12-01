@extends('layouts.admin')

@section('title', 'Usuários')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="adm-title">Usuários do painel</h1>
            <p class="adm-muted mt-1">Assistentes não veem financeiro, usuários, configurações nem auditoria.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="adm-btn">+ Novo usuário</a>
    </div>

    {{-- Celular: cards. Desktop: tabela. --}}
    <ul class="grid gap-3 md:hidden">
        @foreach ($users as $user)
            <li class="adm-card !p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-white">{{ $user->name }}</p>
                        <p class="truncate text-sm text-davi-silver">{{ $user->email }}</p>
                    </div>
                    <a href="{{ route('admin.users.edit', $user) }}" class="adm-btn-ghost !h-9 !px-4 shrink-0">Editar</a>
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="adm-badge bg-white/10 text-white">{{ $user->role->label() }}</span>
                    <span @class(['adm-badge', 'bg-emerald-500/15 text-emerald-300' => $user->is_active, 'bg-white/5 text-davi-silver' => ! $user->is_active])>{{ $user->is_active ? 'Ativo' : 'Desativado' }}</span>
                </div>
            </li>
        @endforeach
    </ul>

    <div class="adm-card hidden !p-0 overflow-hidden md:block">
        <table class="adm-table">
            <thead>
                <tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Situação</th><th>Último acesso</th><th class="sr-only">Ações</th></tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td class="font-semibold text-white">{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->role->label() }}</td>
                        <td><span @class(['adm-badge', 'bg-emerald-500/15 text-emerald-300' => $user->is_active, 'bg-white/5 text-davi-silver' => ! $user->is_active])>{{ $user->is_active ? 'Ativo' : 'Desativado' }}</span></td>
                        <td class="text-davi-silver">{{ $user->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="text-right"><a href="{{ route('admin.users.edit', $user) }}" class="text-davi-red hover:underline">Editar</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
