@extends('layouts.admin')

@section('title', $user->exists ? 'Editar usuário' : 'Novo usuário')

@section('content')
    <a href="{{ route('admin.users.index') }}" class="text-sm text-davi-silver hover:text-white">← Usuários</a>
    <h1 class="adm-title mt-2 mb-6">{{ $user->exists ? 'Editar '.$user->name : 'Novo usuário' }}</h1>

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
          class="adm-card flex max-w-4xl flex-col gap-4">
        @csrf
        @if ($user->exists)
            @method('PUT')
        @endif

        <x-admin.field name="name" label="Nome" :value="$user->name" required />
        <x-admin.field name="email" label="E-mail" type="email" :value="$user->email" autocomplete="off" required />

        <div>
            <label for="f-role" class="adm-label">Perfil</label>
            <select id="f-role" name="role" class="adm-input">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" @selected(old('role', $user->role?->value) === $role->value)>{{ $role->label() }}</option>
                @endforeach
            </select>
            <p class="adm-hint">Assistente não vê financeiro, usuários, configurações nem auditoria.</p>
            @error('role') <p class="adm-error">{{ $message }}</p> @enderror
        </div>

        @if ($user->exists)
            <div>
                <span class="adm-label">Situação</span>
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="h-4 w-4 accent-davi-red">
                    Pode acessar o painel
                </label>
                @error('is_active') <p class="adm-error">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <x-admin.field name="password" :label="$user->exists ? 'Nova senha (opcional)' : 'Senha'" type="password" autocomplete="new-password"
                           hint="Mínimo de 10 caracteres, com maiúscula, minúscula, número e símbolo." />
            <x-admin.field name="password_confirmation" label="Confirme a senha" type="password" autocomplete="new-password" />
        </div>

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="adm-btn">{{ $user->exists ? 'Salvar alterações' : 'Criar usuário' }}</button>
            <a href="{{ route('admin.users.index') }}" class="adm-btn-ghost">Cancelar</a>
        </div>
    </form>
@endsection
