@extends('layouts.admin')

@section('title', $student->exists ? 'Editar aluno' : 'Novo aluno')

@section('content')
    <a href="{{ $student->exists ? route('admin.students.show', $student) : route('admin.students.index') }}" class="text-sm text-davi-silver hover:text-white">← {{ $student->exists ? $student->name : 'Alunos' }}</a>
    <h1 class="adm-title mt-2 mb-6">{{ $student->exists ? 'Editar aluno' : 'Novo aluno' }}</h1>

    @if ($lead)
        <p class="mb-4 rounded-xl border border-sky-500/30 bg-sky-500/10 px-4 py-3 text-sm text-sky-200">Dados trazidos do lead <strong>{{ $lead->name }}</strong>. Confira e salve.</p>
    @endif

    <form method="POST" action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}" class="flex flex-col gap-4">
        @csrf
        @if ($student->exists)
            @method('PUT')
        @else
            <input type="hidden" name="lead_id" value="{{ old('lead_id', $student->lead_id) }}">
            @error('lead_id') <p class="adm-error">{{ $message }}</p> @enderror
        @endif

        <div class="grid gap-4 xl:grid-cols-2">
            <section class="adm-card grid content-start gap-4 sm:grid-cols-2">
                <h2 class="adm-subtitle sm:col-span-2">Contato</h2>
                <div class="sm:col-span-2"><x-admin.field name="name" label="Nome" :value="$student->name" required /></div>
                <x-admin.field name="phone" label="WhatsApp" type="tel" :value="$student->phone" placeholder="(85) 99999-0000" />
                <x-admin.field name="instagram" label="Instagram" :value="$student->instagram" placeholder="@perfil" />
                <div class="sm:col-span-2"><x-admin.field name="email" label="E-mail" type="email" :value="$student->email" /></div>
            </section>

            <section class="adm-card grid content-start gap-4">
                <h2 class="adm-subtitle">Acompanhamento</h2>
                <x-admin.field name="goal" label="Objetivo" :value="$student->goal" placeholder="Ex.: ganhar massa e ter mais disposição" />
                @if ($student->exists)
                    <div>
                        <label for="f-status" class="adm-label">Situação</label>
                        <select id="f-status" name="status" class="adm-input">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $student->status?->value) === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <p class="adm-hint">Pausado e encerrado não aparecem em "Renovações".</p>
                    </div>
                @endif
                <div>
                    <label for="f-notes" class="adm-label">Observações</label>
                    <textarea id="f-notes" name="notes" rows="4" maxlength="2000" class="adm-input">{{ old('notes', $student->notes) }}</textarea>
                    <p class="adm-hint">Não registre aqui dados de saúde (peso, medidas, doenças).</p>
                </div>
            </section>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="adm-btn">{{ $student->exists ? 'Salvar alterações' : 'Cadastrar aluno' }}</button>
            <a href="{{ $student->exists ? route('admin.students.show', $student) : route('admin.students.index') }}" class="adm-btn-ghost">Cancelar</a>
        </div>
    </form>
@endsection
