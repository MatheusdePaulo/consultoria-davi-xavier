@extends('layouts.admin')

@section('title', $review->exists ? 'Editar avaliação' : 'Nova avaliação')

@section('content')
    <a href="{{ route('admin.reviews.index') }}" class="text-sm text-davi-silver hover:text-white">← Avaliações</a>
    <h1 class="adm-title mt-2 mb-6">{{ $review->exists ? 'Editar avaliação' : 'Nova avaliação' }}</h1>

    @if ($alerts)
        <div class="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            Palavra(s) de alerta: <strong>{{ implode(', ', $alerts) }}</strong>. Se for publicar, combine um ajuste com o aluno.
        </div>
    @endif

    <form method="POST" action="{{ $review->exists ? route('admin.reviews.update', $review) : route('admin.reviews.store') }}" class="flex flex-col gap-4">
        @csrf
        @if ($review->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 xl:grid-cols-[1fr_1.2fr]">
            <section class="adm-card grid content-start gap-4 sm:grid-cols-2">
                <div>
                    <label for="f-student" class="adm-label">Aluno</label>
                    <select id="f-student" name="student_id" class="adm-input">
                        <option value="">—</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" @selected((string) old('student_id', $review->student_id) === (string) $student->id)>{{ $student->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-admin.field name="author_name" label="Nome exibido" :value="$review->author_name" required hint='Ex.: "Ana S." ou "Aluna da consultoria".' />
                <fieldset x-data="{ rating: {{ (int) old('rating', $review->rating) }} }">
                    <legend class="adm-label">Nota</legend>
                    <div class="flex gap-1">
                        @for ($star = 1; $star <= 5; $star++)
                            <label class="cursor-pointer text-2xl" :class="rating >= {{ $star }} ? 'text-amber-300' : 'text-white/20'">
                                <input type="radio" name="rating" value="{{ $star }}" x-model.number="rating" class="sr-only" @checked((int) old('rating', $review->rating) === $star)>
                                ★<span class="sr-only">{{ $star }}</span>
                            </label>
                        @endfor
                    </div>
                    @error('rating') <p class="adm-error">{{ $message }}</p> @enderror
                </fieldset>
                <div>
                    <label for="f-source" class="adm-label">Onde recebeu</label>
                    <select id="f-source" name="source" class="adm-input">
                        @foreach (\App\Domain\Marketing\Enums\ReviewSource::cases() as $source)
                            <option value="{{ $source->value }}" @selected(old('source', $review->source?->value) === $source->value)>{{ $source->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-admin.field name="received_on" label="Data" type="date" :value="$review->received_on?->format('Y-m-d')" max="{{ today()->format('Y-m-d') }}" class="[color-scheme:dark]" required />
                <label class="flex items-start gap-2 text-sm sm:col-span-2">
                    <input type="hidden" name="authorized" value="0">
                    <input type="checkbox" name="authorized" value="1" @checked(old('authorized', $review->isAuthorized())) class="mt-0.5 h-4 w-4 accent-davi-red">
                    <span>O aluno <strong class="text-white">autorizou publicar</strong> (guarde o print da conversa).</span>
                </label>
            </section>

            <section class="adm-card">
                <label for="f-body" class="adm-label">Depoimento</label>
                <textarea id="f-body" name="body" rows="9" maxlength="1500" required class="adm-input">{{ old('body', $review->body) }}</textarea>
                <p class="adm-hint">Copie exatamente o que o aluno escreveu.</p>
                @error('body') <p class="adm-error">{{ $message }}</p> @enderror
            </section>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="adm-btn">{{ $review->exists ? 'Salvar' : 'Registrar avaliação' }}</button>
            <a href="{{ route('admin.reviews.index') }}" class="adm-btn-ghost">Cancelar</a>
        </div>
    </form>

    @if ($review->exists)
        @can('delete', $review)
            <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="mt-6" onsubmit="return confirm('Excluir esta avaliação definitivamente?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-sm text-red-300 underline hover:text-red-200">Excluir avaliação</button>
            </form>
        @endcan
    @endif
@endsection
