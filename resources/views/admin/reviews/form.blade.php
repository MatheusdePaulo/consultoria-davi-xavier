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

    @php
        // Conversa inicial do montador: a que voltou com erro de validação (old), a salva, ou 1 mensagem do aluno vazia.
        // Foto que já existia é mostrada pela rota do painel (índice da mensagem na conversa salva).
        $savedPhotos = [];
        foreach ($review->messages ?? [] as $savedIndex => $saved) {
            if (($saved['type'] ?? null) === \App\Domain\Marketing\Models\Review::TYPE_PHOTO && ! empty($saved['photo'])) {
                $savedPhotos[$saved['photo']] = route('admin.reviews.photo', [$review, $savedIndex]);
            }
        }
        $conversation = collect(old('messages', $review->messages ?: [['from' => 'aluno', 'type' => 'text', 'text' => '']]))
            ->values()
            ->map(fn (array $message, int $i): array => [
                'id' => $i + 1,
                'from' => $message['from'] ?? 'aluno',
                'type' => $message['type'] ?? 'text',
                'text' => $message['text'] ?? '',
                'keep' => $message['keep'] ?? $message['photo'] ?? null,
                'preview' => $savedPhotos[$message['keep'] ?? $message['photo'] ?? ''] ?? null,
            ])->all();
        $conversationErrors = collect($errors->getMessages())->filter(fn ($messages, string $key): bool => str_starts_with($key, 'messages'))->flatten()->unique();
    @endphp

    <form method="POST" action="{{ $review->exists ? route('admin.reviews.update', $review) : route('admin.reviews.store') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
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

            {{-- Montador da conversa: aparece na landing como um print de WhatsApp, nesta ordem --}}
            <section class="adm-card"
                     x-data="{
                        msgs: @js($conversation),
                        next: {{ count($conversation) + 1 }},
                        add(from, type) { this.msgs.push({ id: this.next++, from: from, type: type, text: '', keep: null, preview: null }); },
                        move(i, step) { const j = i + step; if (j < 0 || j >= this.msgs.length) return; this.msgs.splice(j, 0, this.msgs.splice(i, 1)[0]); },
                        remove(i) { this.msgs.splice(i, 1); },
                        pick(m, event) { const file = event.target.files[0]; m.preview = file ? URL.createObjectURL(file) : null; }
                     }">
                <p class="adm-label">Conversa</p>
                <p class="adm-hint mb-3">Monte como aconteceu no WhatsApp: mensagens do aluno à esquerda, do Davi à direita. Copie os textos exatamente como foram escritos.</p>

                @if ($conversationErrors->isNotEmpty())
                    <div class="mb-3 rounded-xl border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-200">
                        @foreach ($conversationErrors as $error) <p>{{ $error }}</p> @endforeach
                    </div>
                @endif

                <div class="flex flex-col gap-3 rounded-xl bg-[#0b1218] p-3">
                    <template x-for="(m, i) in msgs" :key="m.id">
                        <div class="flex flex-col gap-1.5 rounded-xl p-3 w-[92%] sm:w-[80%]"
                             :class="m.from === 'davi' ? 'self-end bg-[#065f46]/45' : 'self-start bg-[#1c2a33]'">
                            <input type="hidden" :name="`messages[${i}][from]`" :value="m.from">
                            <input type="hidden" :name="`messages[${i}][type]`" :value="m.type">
                            <input type="hidden" :name="`messages[${i}][keep]`" :value="m.keep ?? ''">

                            <div class="flex items-center gap-1 text-xs">
                                <button type="button" class="rounded-full bg-white/10 px-2 py-0.5 font-semibold text-white hover:bg-white/20"
                                        @click="m.from = m.from === 'davi' ? 'aluno' : 'davi'" title="Trocar quem enviou"
                                        x-text="(m.from === 'davi' ? 'Davi' : 'Aluno') + (m.type === 'photo' ? ' · foto' : '') + ' ⇄'"></button>
                                <span class="ml-auto"></span>
                                <button type="button" class="rounded px-1.5 text-davi-silver hover:text-white disabled:opacity-30" @click="move(i, -1)" :disabled="i === 0" aria-label="Subir mensagem">↑</button>
                                <button type="button" class="rounded px-1.5 text-davi-silver hover:text-white disabled:opacity-30" @click="move(i, 1)" :disabled="i === msgs.length - 1" aria-label="Descer mensagem">↓</button>
                                <button type="button" class="rounded px-1.5 text-red-300 hover:text-red-200 disabled:opacity-30" @click="remove(i)" :disabled="msgs.length === 1" aria-label="Remover mensagem">✕</button>
                            </div>

                            <template x-if="m.type === 'text'">
                                <textarea :name="`messages[${i}][text]`" x-model="m.text" rows="3" maxlength="1000" required
                                          class="adm-input !bg-black/30" :placeholder="m.from === 'davi' ? 'Resposta do Davi' : 'Mensagem do aluno'"></textarea>
                            </template>

                            <template x-if="m.type === 'photo'">
                                <div class="flex flex-col gap-2">
                                    <img x-show="m.preview" :src="m.preview" alt="" class="max-h-52 w-auto self-start rounded-lg object-contain">
                                    <input type="file" :name="`messages[${i}][photo]`" accept="image/jpeg,image/png,image/webp" @change="pick(m, $event)"
                                           class="text-xs text-davi-silver file:mr-2 file:rounded-full file:border-0 file:bg-white/10 file:px-3 file:py-1 file:text-white">
                                    <p class="text-[11px] leading-4 text-amber-200/80">Rosto só com autorização do aluno para mostrar o rosto. Sem isso, cubra o rosto antes de enviar.</p>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="mt-3 flex flex-wrap gap-2" x-show="msgs.length < 12">
                    <button type="button" class="adm-btn-ghost !h-9 !px-4" @click="add('aluno', 'text')">+ Mensagem do aluno</button>
                    <button type="button" class="adm-btn-ghost !h-9 !px-4" @click="add('davi', 'text')">+ Resposta do Davi</button>
                    <button type="button" class="adm-btn-ghost !h-9 !px-4" @click="add('aluno', 'photo')">+ Foto</button>
                </div>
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
