@extends('layouts.admin')

@section('title', 'Planos')

@section('content')
    <a href="{{ route('admin.students.index') }}" class="text-sm text-davi-silver hover:text-white">← Alunos</a>
    <h1 class="adm-title mt-2">Planos</h1>
    <p class="adm-muted mt-1 mb-6">Valor e parcelas são só sugestões: dá para ajustar em cada período. Plano não é apagado, só desativado.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-4 xl:grid-cols-[1fr_400px]">
        <section class="flex flex-col gap-3">
            @forelse ($plans as $plan)
                <form method="POST" action="{{ route('admin.plans.update', $plan) }}" @class(['adm-card grid gap-3 !p-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto_auto] lg:items-end', 'opacity-60' => ! $plan->is_active])>
                    @csrf
                    @method('PUT')
                    @foreach ([
                        ['name', 'Nome', $plan->name, 'text', ''],
                        ['duration_months', 'Meses', $plan->duration_months, 'number', 'min=1 max=36'],
                        ['price', 'Valor (R$)', number_format($plan->price_cents / 100, 2, ',', '.'), 'text', 'inputmode=decimal'],
                        ['installments', 'Parcelas', $plan->installments, 'number', 'min=1 max=24'],
                    ] as [$field, $label, $value, $type, $extra])
                        <div>
                            <label for="p{{ $plan->id }}-{{ $field }}" class="adm-label">{{ $label }}</label>
                            <input id="p{{ $plan->id }}-{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value }}" {{ $extra }} required class="adm-input">
                        </div>
                    @endforeach
                    <label class="flex h-12 items-center gap-2 text-sm">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked($plan->is_active) class="h-4 w-4 accent-davi-red"> Ativo
                    </label>
                    <button type="submit" class="adm-btn-ghost h-12">Salvar</button>
                </form>
            @empty
                <p class="adm-card adm-muted">Nenhum plano ainda. Crie o primeiro ao lado.</p>
            @endforelse
        </section>

        <form method="POST" action="{{ route('admin.plans.store') }}" class="adm-card adm-card-accent flex h-fit flex-col gap-4">
            @csrf
            <h2 class="adm-subtitle">Novo plano</h2>
            <x-admin.field name="name" label="Nome" placeholder="Ex.: Projeto 12 meses" required />
            <div class="grid grid-cols-2 gap-3">
                <x-admin.field name="duration_months" label="Meses" type="number" min="1" max="36" value="12" required />
                <x-admin.field name="installments" label="Parcelas" type="number" min="1" max="24" value="12" required />
            </div>
            <x-admin.field name="price" label="Valor total (R$)" inputmode="decimal" placeholder="3.600,00" required />
            <input type="hidden" name="is_active" value="1">
            <button type="submit" class="adm-btn">Criar plano</button>
        </form>
    </div>
@endsection
