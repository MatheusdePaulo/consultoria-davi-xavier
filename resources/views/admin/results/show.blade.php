@extends('layouts.admin')

@section('title', $result->display_name)

@php use App\Domain\Results\Enums\AuthorizationStatus; use App\Domain\Results\Enums\ResultStatus; @endphp

@section('content')
    <a href="{{ route('admin.results.index') }}" class="text-sm text-davi-silver hover:text-white">← Resultados</a>

    <div class="mt-2 mb-5 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="adm-title break-words">{{ $result->display_name }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="adm-badge {{ $result->status->badgeClasses() }}">{{ $result->status->label() }}</span>
                <span class="adm-badge {{ $result->authorization->badgeClasses() }}">{{ $result->authorization->label() }}</span>
                @if ($result->student)
                    <a href="{{ route('admin.students.show', $result->student) }}" class="adm-badge bg-white/5 text-davi-silver hover:text-white">{{ $result->student->name }} →</a>
                @endif
            </div>
        </div>
        <a href="{{ route('admin.results.edit', $result) }}" class="adm-btn-ghost">Editar</a>
    </div>

    @error('status')
        <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ $message }}</div>
    @enderror
    @if ($alerts)
        <div class="mb-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            A legenda tem palavra(s) de alerta: <strong>{{ implode(', ', $alerts) }}</strong>. Revise antes de aprovar.
        </div>
    @endif

    <div class="grid gap-4 xl:grid-cols-[1fr_380px]">
        <section class="adm-card !p-3 sm:!p-4">
            @if (session('framing_warnings'))
                <ul class="mb-3 list-disc space-y-1 rounded-xl border border-amber-500/30 bg-amber-500/10 py-3 pl-8 pr-4 text-sm text-amber-200">
                    @foreach (session('framing_warnings') as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($result->composite_path)
                <figure>
                    <img src="{{ route('admin.results.file', [$result, 'montagem']) }}" alt="Antes e depois padronizado — {{ $result->display_name }}" width="1095" height="795" class="aspect-[1095/795] w-full rounded-xl bg-black">
                    <figcaption class="mt-2 flex flex-wrap items-center justify-between gap-2 px-1 text-xs text-davi-silver">
                        <span>
                            Montagem padronizada · 1095×795
                            @unless ($result->composition['reviewed'] ?? false)
                                · <span class="font-semibold text-amber-300">enquadramento pelo centro, ainda não conferido</span>
                            @endunless
                        </span>
                        @can('update', $result)
                            <a href="{{ route('admin.results.framing.edit', $result) }}" class="adm-btn-ghost !h-9">Ajustar enquadramento</a>
                        @endcan
                    </figcaption>
                </figure>
            @endif

            <details @if (! $result->composite_path) open @endif class="mt-3">
                <summary class="cursor-pointer px-1 text-sm font-semibold text-davi-silver hover:text-white">Fotos originais</summary>
                <div @class(['mt-3 grid gap-3', 'grid-cols-2' => ! $result->isSinglePhoto() || $result->hasSecondRow(), 'mx-auto max-w-xl' => $result->isSinglePhoto() && ! $result->hasSecondRow()])>
                    @foreach (array_unique([
                        'antes' => $result->before_path, 'depois' => $result->after_path,
                        'antes-2' => $result->second_before_path, 'depois-2' => $result->second_after_path,
                    ]) as $file => $path)
                        @continue($path === null)
                        <figure>
                            <img src="{{ route('admin.results.file', [$result, $file]) }}" alt="Foto original — {{ $result->display_name }}" loading="lazy" class="w-full rounded-xl bg-black object-contain">
                            <figcaption class="mt-1.5 text-center text-xs font-semibold uppercase tracking-wider text-davi-silver">{{ str_replace('-2', ' (2º ângulo)', $file) }}</figcaption>
                        </figure>
                    @endforeach
                </div>
                @unless ($result->composite_path)
                    @can('update', $result)
                        <a href="{{ route('admin.results.framing.edit', $result) }}" class="adm-btn mt-3">Padronizar fotos (1095×795)</a>
                    @endcan
                @endunless
            </details>
            @if ($result->period_label || $result->caption)
                <div class="mt-4 px-1">
                    @if ($result->period_label) <p class="text-sm font-semibold text-white">{{ $result->period_label }}</p> @endif
                    @if ($result->caption) <p class="mt-1 whitespace-pre-line text-sm">{{ $result->caption }}</p> @endif
                </div>
            @endif
            <p class="mt-3 px-1 text-[11px] text-davi-silver">No site, sempre com o aviso: "{{ $disclaimer }}"</p>
        </section>

        <aside class="flex flex-col gap-4">
            {{-- 1. Autorização --}}
            <section @class(['adm-card', 'adm-card-accent' => ! $result->isAuthorized()])>
                <h2 class="adm-subtitle">Autorização de imagem</h2>
                @if ($result->isAuthorized())
                    <p class="adm-muted mt-1">Assinada em {{ $result->authorized_at->format('d/m/Y') }}.</p>
                    @unless ($result->authorization_path)
                        <p class="adm-hint">Foto que já estava no site, sem termo anexado aqui. Guarde a autorização por escrito do aluno.</p>
                    @endunless
                    <div class="mt-3 flex flex-wrap gap-2">
                        @if ($result->authorization_path)
                            <a href="{{ route('admin.results.file', [$result, 'termo']) }}" target="_blank" rel="noopener" class="adm-btn-ghost !h-10">Ver termo</a>
                        @endif
                        <form method="POST" action="{{ route('admin.results.authorization.destroy', $result) }}" onsubmit="return confirm('Registrar que o aluno REVOGOU a autorização? O antes/depois sai do site na hora.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="h-10 rounded-full border border-red-500/30 px-4 text-sm font-semibold text-red-300 hover:bg-red-500/10">Aluno revogou</button>
                        </form>
                    </div>
                @else
                    <p class="adm-muted mt-1">
                        @if ($result->authorization === AuthorizationStatus::Revoked)
                            Revogada em {{ $result->revoked_at?->format('d/m/Y') }}. Para voltar a usar, precisa de um termo novo.
                        @else
                            1) Imprima o termo, 2) colha a assinatura, 3) anexe aqui.
                        @endif
                    </p>
                    <a href="{{ route('admin.results.term', $result) }}" target="_blank" class="adm-btn-ghost mt-3 !h-10 w-full">Imprimir termo</a>
                    <form method="POST" action="{{ route('admin.results.authorization.store', $result) }}" enctype="multipart/form-data" class="mt-3 flex flex-col gap-3">
                        @csrf
                        <div>
                            <label for="f-term" class="adm-label">Termo assinado (foto ou PDF)</label>
                            <input id="f-term" name="term_file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-white/10 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
                            @error('term_file') <p class="adm-error">{{ $message }}</p> @enderror
                        </div>
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" name="confirm" value="1" required class="mt-0.5 h-4 w-4 accent-davi-red">
                            Confirmo que o termo está assinado pelo aluno.
                        </label>
                        <button type="submit" class="adm-btn">Registrar autorização</button>
                    </form>
                @endif
            </section>

            {{-- 2. Situação --}}
            <section class="adm-card">
                <h2 class="adm-subtitle">Situação</h2>
                @if ($result->isOnSite())
                    <p class="mt-2 text-sm"><span class="adm-badge bg-emerald-500/15 text-emerald-300">No site agora</span></p>
                    <form method="POST" action="{{ route('admin.results.status.update', $result) }}" class="mt-3" onsubmit="return confirm('Tirar este antes/depois do site? Ele volta para rascunho e pode ser aprovado de novo depois.')">
                        @csrf
                        @method('PUT')
                        <button type="submit" name="status" value="{{ ResultStatus::Draft->value }}" class="w-full rounded-full border border-davi-red px-4 py-2.5 text-sm font-semibold text-white hover:bg-davi-red/20">Tirar do site</button>
                    </form>
                @else
                    <p class="mt-2 text-sm text-davi-silver">Fora do site.</p>
                @endif
                <form method="POST" action="{{ route('admin.results.status.update', $result) }}" class="mt-3 flex flex-wrap gap-2">
                    @csrf
                    @method('PUT')
                    @foreach (ResultStatus::cases() as $status)
                        @continue($status === ResultStatus::Approved && auth()->user()->cannot('approve', $result))
                        <button type="submit" name="status" value="{{ $status->value }}" @disabled($result->status === $status || ($status === ResultStatus::Approved && ! $result->isAuthorized()))
                                @class(['rounded-full border px-4 py-2 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-35', 'border-davi-red bg-davi-red text-white' => $result->status === $status, 'border-white/15 text-white hover:border-white/40' => $result->status !== $status])>
                            {{ $status === ResultStatus::Approved ? 'Aprovar para o site' : $status->label() }}
                        </button>
                    @endforeach
                </form>
                @cannot('approve', $result)
                    <p class="adm-hint">A aprovação para o site é feita pelo Davi.</p>
                @endcannot
            </section>

            @can('delete', $result)
                <form method="POST" action="{{ route('admin.results.destroy', $result) }}" onsubmit="return confirm('Excluir DEFINITIVAMENTE as fotos e o termo? Isso não pode ser desfeito.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full rounded-full border border-red-500/30 px-4 py-2.5 text-sm font-semibold text-red-300 hover:bg-red-500/10">Excluir fotos e termo (LGPD)</button>
                </form>
            @endcan
        </aside>
    </div>
@endsection
