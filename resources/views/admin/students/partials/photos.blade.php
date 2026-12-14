{{-- Fotos de acompanhamento: o aluno manda ao longo do tempo; duas delas viram um antes/depois. --}}
@php
    $photoErrors = $errors->hasAny(['photos', 'photos.*', 'taken_on', 'note']);
    $labels = $student->photos->mapWithKeys(fn ($photo, $index) => [$photo->id => 'Foto '.($index + 1).' ('.$photo->taken_on->format('d/m/Y').')']);
@endphp
<section id="fotos" class="adm-card scroll-mt-24"
         x-data="{ upload: @js($photoErrors || $student->photos->isEmpty()), before: @js(old('before_photo_id') ? (int) old('before_photo_id') : null), after: @js(old('after_photo_id') ? (int) old('after_photo_id') : null), labels: @js($labels), count: 0 }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="adm-subtitle">Fotos de acompanhamento @if ($student->photos->isNotEmpty())<span class="font-normal text-davi-silver">({{ $student->photos->count() }})</span>@endif</h2>
            <p class="adm-muted mt-1">Guarde aqui as fotos que o aluno manda (a de cada mês, por exemplo). Depois escolha qual é o <strong class="text-white">antes</strong> e qual é o <strong class="text-white">depois</strong>.</p>
        </div>
        <button type="button" x-show="!upload" @click="upload = true" class="adm-btn-ghost !h-10">+ Adicionar fotos</button>
    </div>

    <form x-cloak x-show="upload" x-transition method="POST" enctype="multipart/form-data" action="{{ route('admin.students.photos.store', $student) }}"
          class="mt-4 grid gap-3 rounded-xl border border-white/10 p-4 sm:grid-cols-[1fr_170px] lg:grid-cols-[1fr_170px_1fr_auto] lg:items-end">
        @csrf
        <div>
            <label for="f-photos" class="adm-label">Fotos</label>
            <label for="f-photos" class="adm-input flex cursor-pointer items-center text-sm text-davi-silver hover:border-white/30">
                <span x-text="count ? (count === 1 ? '1 foto escolhida' : count + ' fotos escolhidas') : 'Escolher uma ou várias'"></span>
            </label>
            <input id="f-photos" name="photos[]" type="file" multiple required accept="image/jpeg,image/png,image/webp" class="sr-only" @change="count = $event.target.files.length">
            @error('photos') <p class="adm-error">{{ $message }}</p> @enderror
            @if ($errors->has('photos.*')) <p class="adm-error">{{ $errors->first('photos.*') }}</p> @endif
        </div>
        <div>
            <label for="f-taken-on" class="adm-label">Data</label>
            <input id="f-taken-on" type="date" name="taken_on" value="{{ old('taken_on', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required class="adm-input [color-scheme:dark]">
            @error('taken_on') <p class="adm-error">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2 lg:col-span-1">
            <label for="f-photo-note" class="adm-label">Anotação (opcional)</label>
            <input id="f-photo-note" name="note" value="{{ old('note') }}" maxlength="120" class="adm-input" placeholder="Ex.: fim do 2º mês">
            @error('note') <p class="adm-error">{{ $message }}</p> @enderror
        </div>
        <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
            <button type="submit" class="adm-btn h-12">Salvar fotos</button>
            @if ($student->photos->isNotEmpty())
                <button type="button" @click="upload = false" class="adm-btn-ghost h-12">Cancelar</button>
            @endif
        </div>
        <p class="adm-hint sm:col-span-2 lg:col-span-4 !mt-0">JPG, PNG ou WebP até 10 MB cada, até {{ \App\Http\Requests\Admin\Students\StoreStudentPhotosRequest::MAX_PHOTOS }} por vez. A localização (GPS) do celular é apagada.</p>
    </form>

    @if ($student->photos->isNotEmpty())
        <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
            @foreach ($student->photos as $index => $photo)
                <li class="flex flex-col gap-2 rounded-xl border p-2 transition"
                    :class="before === {{ $photo->id }} ? 'border-sky-400/70 bg-sky-500/5' : (after === {{ $photo->id }} ? 'border-emerald-400/70 bg-emerald-500/5' : 'border-white/10')">
                    <a href="{{ route('admin.students.photos.file', [$student, $photo]) }}" target="_blank" rel="noopener" class="relative block overflow-hidden rounded-lg bg-black" title="Abrir a foto">
                        <img src="{{ route('admin.students.photos.file', [$student, $photo]) }}" alt="Foto {{ $index + 1 }} de {{ $student->name }}, {{ $photo->taken_on->format('d/m/Y') }}" loading="lazy" class="aspect-[3/4] w-full object-cover">
                        <span x-cloak x-show="before === {{ $photo->id }}" class="absolute left-2 top-2 rounded-full bg-sky-500 px-2.5 py-0.5 text-xs font-bold text-white">ANTES</span>
                        <span x-cloak x-show="after === {{ $photo->id }}" class="absolute left-2 top-2 rounded-full bg-emerald-500 px-2.5 py-0.5 text-xs font-bold text-white">DEPOIS</span>
                    </a>
                    <div class="min-w-0 px-1">
                        <p class="text-sm font-semibold text-white">Foto {{ $index + 1 }} <span class="font-normal text-davi-silver">· {{ $photo->taken_on->format('d/m/Y') }}</span></p>
                        @if ($photo->note)
                            <p class="truncate text-xs text-davi-silver" title="{{ $photo->note }}">{{ $photo->note }}</p>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <button type="button" @click="before = before === {{ $photo->id }} ? null : {{ $photo->id }}; if (after === {{ $photo->id }}) after = null"
                                :class="before === {{ $photo->id }} ? 'bg-sky-500 border-sky-500' : 'border-white/15 hover:border-white/40'"
                                class="rounded-full border py-1.5 text-xs font-semibold text-white transition">Antes</button>
                        <button type="button" @click="after = after === {{ $photo->id }} ? null : {{ $photo->id }}; if (before === {{ $photo->id }}) before = null"
                                :class="after === {{ $photo->id }} ? 'bg-emerald-500 border-emerald-500' : 'border-white/15 hover:border-white/40'"
                                class="rounded-full border py-1.5 text-xs font-semibold text-white transition">Depois</button>
                    </div>
                    <form method="POST" action="{{ route('admin.students.photos.destroy', [$student, $photo]) }}" class="px-1" onsubmit="return confirm('Excluir a foto {{ $index + 1 }} ({{ $photo->taken_on->format('d/m/Y') }})? Os antes/depois já criados com ela continuam.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs text-davi-silver underline hover:text-white">excluir</button>
                    </form>
                </li>
            @endforeach
        </ul>

        @can('create', \App\Domain\Results\Models\Result::class)
            <form method="POST" action="{{ route('admin.students.results.store', $student) }}" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-white/10 px-4 py-3">
                @csrf
                <input type="hidden" name="before_photo_id" :value="before ?? ''">
                <input type="hidden" name="after_photo_id" :value="after ?? ''">
                <p class="text-sm">
                    <span class="text-davi-silver">Antes:</span> <span class="font-semibold text-white" x-text="before ? labels[before] : 'escolha uma foto'"></span>
                    <span class="mx-1 text-davi-silver">→</span>
                    <span class="text-davi-silver">Depois:</span> <span class="font-semibold text-white" x-text="after ? labels[after] : 'escolha uma foto'"></span>
                </p>
                <button type="submit" class="adm-btn" :disabled="!before || !after" :class="(!before || !after) && 'opacity-40 cursor-not-allowed'">Criar antes/depois</button>
                @error('before_photo_id') <p class="adm-error w-full">{{ $message }}</p> @enderror
                @error('after_photo_id') <p class="adm-error w-full">{{ $message }}</p> @enderror
            </form>
        @endcan
    @endif
</section>
