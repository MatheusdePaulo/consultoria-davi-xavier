@extends('layouts.admin')

@section('title', 'Minha conta')

@section('content')
    <h1 class="adm-title mb-6">Minha conta</h1>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="adm-card">
            <h2 class="adm-subtitle">Dados</h2>
            <dl class="mt-3 grid gap-3 text-sm">
                <div><dt class="text-davi-silver">Nome</dt><dd class="text-white">{{ auth()->user()->name }}</dd></div>
                <div><dt class="text-davi-silver">E-mail</dt><dd class="text-white break-all">{{ auth()->user()->email }}</dd></div>
                <div><dt class="text-davi-silver">Perfil</dt><dd class="text-white">{{ auth()->user()->role->label() }}</dd></div>
                <div><dt class="text-davi-silver">Verificação em duas etapas</dt><dd class="text-white">{{ auth()->user()->hasTwoFactorEnabled() ? 'Ativa' : 'Ainda não disponível' }}</dd></div>
            </dl>
        </div>

        <form method="POST" action="{{ route('admin.account.update') }}" class="adm-card flex flex-col gap-4">
            @csrf
            @method('PUT')
            <h2 class="adm-subtitle">Trocar senha</h2>
            <x-admin.field name="current_password" label="Senha atual" type="password" autocomplete="current-password" required />
            <x-admin.field name="password" label="Nova senha" type="password" autocomplete="new-password" required
                           hint="Mínimo de 10 caracteres, com maiúscula, minúscula, número e símbolo." />
            <x-admin.field name="password_confirmation" label="Confirme a nova senha" type="password" autocomplete="new-password" required />
            <div><button type="submit" class="adm-btn">Salvar nova senha</button></div>
        </form>
    </div>
@endsection
