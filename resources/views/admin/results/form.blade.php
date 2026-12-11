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
            @php $isGrid = $result->exists && $result->second_before_path !== null && $result->second_before_path === $result->before_path; @endphp
            <section class="adm-card grid content-start gap-4" x-data="{ second: @js(($result->hasSecondRow() && ! $isGrid) || $errors->hasAny(['second_before_photo', 'second_after_photo'])) }">
                <h2 class="adm-subtitle">Fotos</h2>
                @foreach ([
                    ['before_photo' => ['Antes', 'antes'], 'after_photo' => ['Depois', 'depois']],
                    ['second_before_photo' => ['Antes — 2º ângulo', 'antes-2'], 'second_after_photo' => ['Depois — 2º ângulo', 'depois-2']],
                ] as $row => $fields)
                    <div @if ($row === 1) x-show="second" x-cloak @endif class="grid gap-4 sm:grid-cols-2">
                        @foreach ($fields as $field => [$label, $file])
                            @php
                                $slot = str_replace('_photo', '', $field);
                                $hasFile = $result->exists && $result->{$slot.'_path'} !== null;
                            @endphp
                            <div x-data="{ preview: @js($hasFile ? route('admin.results.file', [$result, $file]) : null) }">
                                <label for="f-{{ $field }}" class="adm-label">{{ $label }}</label>
                                <label for="f-{{ $field }}" class="flex aspect-[3/4] cursor-pointer items-center justify-center overflow-hidden rounded-xl border border-dashed border-white/20 bg-white/5 text-sm text-davi-silver hover:border-white/40">
                                    <img x-show="preview" x-cloak :src="preview" alt="Prévia: {{ mb_strtolower($label) }}" class="h-full w-full object-contain">
                                    <span x-show="!preview" class="px-3 text-center">{{ str_starts_with($field, 'before') || str_starts_with($field, 'second_before') ? 'Escolher foto' : 'Escolher foto (ou deixe vazio)' }}</span>
                                </label>
                                <input id="f-{{ $field }}" name="{{ $field }}" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @if ($field === 'before_photo' && ! $result->exists) required @endif
                                       @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview">
                                @error($field) <p class="adm-error">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>
                @endforeach

                <fieldset class="rounded-xl border border-white/10 px-4 py-3">
                    <legend class="px-1 text-sm font-semibold text-white">Imagem com as fotos já juntas (só "Antes" preenchido)</legend>
                    <div class="mt-1 flex flex-wrap gap-x-5 gap-y-2 text-sm">
                        <label class="flex items-center gap-2"><input type="radio" name="combined_layout" value="pair" @checked(old('combined_layout', $isGrid ? 'grid' : 'pair') === 'pair') class="h-4 w-4 accent-davi-red"> 2 fotos (antes | depois)</label>
                        <label class="flex items-center gap-2"><input type="radio" name="combined_layout" value="grid" @checked(old('combined_layout', $isGrid ? 'grid' : 'pair') === 'grid') class="h-4 w-4 accent-davi-red"> 4 fotos em grade (2 ângulos)</label>
                    </div>
                </fieldset>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" x-show="!second" @click="second = true" class="adm-btn-ghost !h-10">+ Outro ângulo (grade 2×2)</button>
                    @if ($result->hasSecondRow() && ! $isGrid)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="remove_second_row" value="1" class="h-4 w-4 accent-davi-red">
                            Remover o 2º ângulo
                        </label>
                    @endif
                </div>
                <p class="adm-hint">
                    JPG, PNG ou WebP até 10 MB. <strong class="text-white">Antes e depois já juntos numa imagem só?</strong> Envie em "Antes" e deixe "Depois" vazio: o sistema separa as duas.
                    Depois de salvar, a montagem padronizada (1095×795) é feita na tela de enquadramento. A localização (GPS) do celular é apagada.
                </p>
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
