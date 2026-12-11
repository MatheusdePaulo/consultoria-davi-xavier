@extends('layouts.admin')

@section('title', $result->exists ? 'Editar antes/depois' : 'Novo antes/depois')

@section('content')
    <a href="{{ $result->exists ? route('admin.results.show', $result) : route('admin.results.index') }}" class="text-sm text-davi-silver hover:text-white">← {{ $result->exists ? $result->display_name : 'Resultados' }}</a>
    <h1 class="adm-title mt-2 mb-6">{{ $result->exists ? 'Editar antes/depois' : 'Novo antes/depois' }}</h1>

    <form method="POST" enctype="multipart/form-data" action="{{ $result->exists ? route('admin.results.update', $result) : route('admin.results.store') }}" class="flex flex-col gap-4">
        @csrf
        @if ($result->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 xl:grid-cols-2">
            <section class="adm-card grid content-start gap-4">
                <h2 class="adm-subtitle">Fotos</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (['before_photo' => ['Antes', 'antes'], 'after_photo' => ['Depois', 'depois']] as $field => [$label, $file])
                        <div x-data="{ preview: @js($result->exists ? route('admin.results.file', [$result, $file]) : null) }">
                            <label for="f-{{ $field }}" class="adm-label">{{ $label }}</label>
                            <label for="f-{{ $field }}" class="flex aspect-[3/4] cursor-pointer items-center justify-center overflow-hidden rounded-xl border border-dashed border-white/20 bg-white/5 text-sm text-davi-silver hover:border-white/40">
                                <img x-show="preview" x-cloak :src="preview" alt="Prévia: {{ mb_strtolower($label) }}" class="h-full w-full object-cover">
                                <span x-show="!preview">Escolher foto</span>
                            </label>
                            <input id="f-{{ $field }}" name="{{ $field }}" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @if (! $result->exists) required @endif
                                   @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview">
                            @error($field) <p class="adm-error">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
                <p class="adm-hint">JPG, PNG ou WebP até 10 MB. As fotos são reduzidas e a localização (GPS) do celular é apagada ao salvar.</p>
            </section>

            <section class="adm-card grid content-start gap-4">
                <h2 class="adm-subtitle">Informações</h2>
                <div>
                    <label for="f-student" class="adm-label">Aluno</label>
                    <select id="f-student" name="student_id" class="adm-input">
                        <option value="">—</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected((string) old('student_id', $result->student_id) === (string) $student->id)>{{ $student->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-admin.field name="display_name" label="Nome exibido" :value="$result->display_name" required hint='Título do card no site. Ex.: "Emagrecimento e definição" ou "Ana, 34 anos".' />
                <x-admin.field name="period_label" label="Tempo de acompanhamento" :value="$result->period_label" placeholder="Ex.: 16 semanas" />
                <div>
                    <label for="f-caption" class="adm-label">Legenda</label>
                    <textarea id="f-caption" name="caption" rows="4" maxlength="600" class="adm-input">{{ old('caption', $result->caption) }}</textarea>
                    <p class="adm-hint">Sem prometer resultado nem citar peso ou medidas.</p>
                    @error('caption') <p class="adm-error">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="adm-btn">{{ $result->exists ? 'Salvar alterações' : 'Salvar rascunho' }}</button>
            <a href="{{ $result->exists ? route('admin.results.show', $result) : route('admin.results.index') }}" class="adm-btn-ghost">Cancelar</a>
        </div>
    </form>
@endsection
