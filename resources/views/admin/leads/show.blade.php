@extends('layouts.admin')

@section('title', $lead->name)

@section('content')
    <a href="{{ route('admin.leads.index') }}" class="text-sm text-davi-silver hover:text-white">← Leads</a>

    <div class="mt-2 mb-5 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="adm-title break-words">{{ $lead->name }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="adm-badge {{ $lead->stage->badgeClasses() }}">{{ $lead->stage->label() }}</span>
                <span class="adm-badge bg-white/5 text-davi-silver">{{ $lead->source->label() }}</span>
                @if ($lead->went_through_followup)
                    <span class="adm-badge bg-sky-500/15 text-sky-300" title="Uma venda deste lead conta como Venda FUP">Passou por FUP</span>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($lead->student)
                <a href="{{ route('admin.students.show', $lead->student) }}" class="adm-btn-ghost">Ver aluno →</a>
            @elseif ($lead->stage === \App\Domain\Leads\Enums\LeadStage::Won)
                <a href="{{ route('admin.students.create', ['lead' => $lead->id]) }}" class="adm-btn">Cadastrar como aluno</a>
            @endif
            <a href="{{ route('admin.leads.edit', $lead) }}" class="adm-btn-ghost">Editar</a>
        </div>
    </div>

    @error('stage')
        <div class="mb-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ $message }}</div>
    @enderror

    <div class="grid gap-4 lg:grid-cols-[1fr_380px]">
        <div class="flex flex-col gap-4">
            {{-- Mudar de etapa --}}
            <section class="adm-card" x-data="{ stage: '' }">
                <h2 class="adm-subtitle">Mudar etapa</h2>
                <p class="adm-muted mt-1">Cada mudança entra nas métricas do dia escolhido.</p>
                <form method="POST" action="{{ route('admin.leads.stage.store', $lead) }}" class="mt-3">
                    @csrf
                    <div class="flex flex-wrap gap-2">
                        @foreach ($quickStages as $stage)
                            <button type="button" @click="stage = '{{ $stage->value }}'"
                                    :class="stage === '{{ $stage->value }}' ? 'bg-davi-red border-davi-red' : ''"
                                    @disabled($lead->stage === $stage)
                                    class="rounded-full border border-white/15 px-3.5 py-2 text-sm font-semibold text-white transition hover:border-white/40 disabled:cursor-not-allowed disabled:opacity-35">
                                {{ $stage->label() }}
                            </button>
                        @endforeach
                    </div>
                    <input type="hidden" name="stage" :value="stage">
                    <div x-cloak x-show="stage" x-transition class="mt-3 grid gap-3 sm:grid-cols-[180px_1fr_auto] sm:items-end">
                        <div>
                            <label for="f-occurred" class="adm-label">Quando</label>
                            <input id="f-occurred" type="date" name="occurred_on" value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="adm-input [color-scheme:dark]">
                        </div>
                        <div>
                            <label for="f-stage-note" class="adm-label">Anotação (opcional)</label>
                            <input id="f-stage-note" name="note" maxlength="500" class="adm-input" placeholder="Ex.: call marcada para quinta 19h">
                        </div>
                        <button type="submit" class="adm-btn h-12">Confirmar</button>
                    </div>
                </form>
                @if (! in_array($lead->stage, [\App\Domain\Leads\Enums\LeadStage::New, \App\Domain\Leads\Enums\LeadStage::Won], true))
                    <form method="POST" action="{{ route('admin.leads.stage.destroy', $lead) }}" class="mt-3" onsubmit="return confirm('Desfazer a última mudança de etapa?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs text-davi-silver underline hover:text-white">Desfazer a última mudança de etapa</button>
                    </form>
                @endif
            </section>

            {{-- Registrar venda --}}
            @can('access-finance')
                @if ($lead->stage !== \App\Domain\Leads\Enums\LeadStage::Won)
                    <section class="adm-card adm-card-accent">
                        <h2 class="adm-subtitle">Registrar venda</h2>
                        <p class="adm-muted mt-1">
                            Vai contar como <strong class="text-white">{{ $lead->went_through_followup ? 'Venda FUP' : 'Venda nova' }}</strong>
                            {{ $lead->went_through_followup ? '(o lead passou por follow-up)' : '' }} e entra no Fat. Bruto.
                        </p>
                        <form method="POST" action="{{ route('admin.leads.sales.store', $lead) }}" class="mt-3 grid gap-3 sm:grid-cols-[1fr_180px_auto] sm:items-end">
                            @csrf
                            <x-admin.field name="amount" label="Valor (R$)" inputmode="decimal" placeholder="3.200,00" required />
                            <x-admin.field name="sold_on" label="Data" type="date" :value="today()->format('Y-m-d')" class="[color-scheme:dark]" required />
                            <button type="submit" class="adm-btn h-12">Registrar</button>
                        </form>
                    </section>
                @endif
            @endcan

            {{-- Linha do tempo --}}
            <section class="adm-card">
                <h2 class="adm-subtitle">Linha do tempo</h2>
                <form method="POST" action="{{ route('admin.leads.notes.store', $lead) }}" class="mt-3 flex flex-col gap-2 sm:flex-row">
                    @csrf
                    <select name="type" class="adm-input sm:!w-36" aria-label="Tipo">
                        <option value="note">Anotação</option>
                        <option value="contact">Contato</option>
                    </select>
                    <input name="body" required maxlength="1000" class="adm-input" placeholder="Ex.: mandei áudio explicando o acompanhamento" aria-label="Anotação">
                    <button type="submit" class="adm-btn h-12 shrink-0">Adicionar</button>
                </form>
                @error('body') <p class="adm-error">{{ $message }}</p> @enderror

                <ol class="mt-5 flex flex-col gap-4 border-l border-white/10 pl-5">
                    @foreach ($lead->events as $event)
                        <li class="relative">
                            <span class="absolute -left-[25px] top-1.5 h-2.5 w-2.5 rounded-full {{ $event->type === \App\Domain\Leads\Enums\LeadEventType::StageChanged ? 'bg-davi-red' : 'bg-white/30' }}"></span>
                            <p class="text-sm text-white">
                                @if ($event->type === \App\Domain\Leads\Enums\LeadEventType::StageChanged)
                                    {{ $event->from_stage?->label() }} → <strong>{{ $event->to_stage?->label() }}</strong>
                                @else
                                    {{ $event->type->label() }}
                                @endif
                            </p>
                            @if ($event->body)
                                <p class="mt-0.5 text-sm text-davi-text">{{ $event->body }}</p>
                            @endif
                            <p class="mt-0.5 text-xs text-davi-silver">{{ $event->occurred_at->format('d/m/Y H:i') }} · {{ $event->user?->name ?? 'Sistema' }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="flex flex-col gap-4">
            <section class="adm-card">
                <h2 class="adm-subtitle">Contato</h2>
                <dl class="mt-3 grid gap-3 text-sm">
                    <div><dt class="text-davi-silver">WhatsApp</dt><dd class="text-white">{{ \App\Domain\Leads\Support\Phone::format($lead->phone) ?: '—' }}</dd></div>
                    <div><dt class="text-davi-silver">Instagram</dt><dd class="text-white">{{ $lead->instagram ?: '—' }}</dd></div>
                    <div><dt class="text-davi-silver">E-mail</dt><dd class="break-all text-white">{{ $lead->email ?: '—' }}</dd></div>
                    <div><dt class="text-davi-silver">Responsável</dt><dd class="text-white">{{ $lead->owner?->name ?? '—' }}</dd></div>
                </dl>

                @if ($lead->whatsappUrl())
                    <div class="mt-4" x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="adm-btn w-full" :aria-expanded="open">Chamar no WhatsApp</button>
                        <div x-cloak x-show="open" x-transition class="mt-2 flex flex-col gap-1.5">
                            @foreach ($templates as $label => $template)
                                <a href="{{ $lead->whatsappUrl($template) }}" target="_blank" rel="noopener" class="adm-btn-ghost justify-start !h-10 text-left">Mensagem: {{ $label }}</a>
                            @endforeach
                            <a href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener" class="adm-btn-ghost justify-start !h-10">Sem mensagem</a>
                        </div>
                    </div>
                @endif
            </section>

            <section class="adm-card">
                <h2 class="adm-subtitle">Negociação</h2>
                <dl class="mt-3 grid gap-3 text-sm">
                    <div><dt class="text-davi-silver">Potencial</dt><dd class="text-white">{{ $lead->potential?->label() ?? '—' }}</dd></div>
                    <div><dt class="text-davi-silver">Próximo passo</dt><dd class="text-white">{{ $lead->next_step ?: '—' }}</dd></div>
                    <div><dt class="text-davi-silver">Próximo follow-up</dt><dd @class(['text-amber-300' => $lead->isFollowUpDue(), 'text-white' => ! $lead->isFollowUpDue()])>{{ $lead->next_followup_at?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-davi-silver">Objeção</dt><dd class="text-white">{{ $lead->objection ?: '—' }}</dd></div>
                    @if ($lead->lost_reason)
                        <div><dt class="text-davi-silver">Motivo da perda</dt><dd class="text-white">{{ $lead->lost_reason }}</dd></div>
                    @endif
                    @if ($lead->notes)
                        <div><dt class="text-davi-silver">Observações</dt><dd class="whitespace-pre-line text-white">{{ $lead->notes }}</dd></div>
                    @endif
                </dl>
            </section>

            @can('access-finance')
                @if ($lead->sales->isNotEmpty())
                    <section class="adm-card">
                        <h2 class="adm-subtitle">Vendas</h2>
                        <ul class="mt-3 flex flex-col gap-2 text-sm">
                            @foreach ($lead->sales as $sale)
                                <li class="flex justify-between gap-3"><span>{{ $sale->sold_on->format('d/m/Y') }} · {{ $sale->type->label() }}</span><span class="font-semibold text-white">{{ \App\Domain\Core\Support\Money::format($sale->amount_cents) }}</span></li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endcan

            @can('delete', $lead)
                <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" onsubmit="return confirm('Excluir {{ addslashes($lead->name) }} DEFINITIVAMENTE? A linha do tempo também será apagada. Isso não pode ser desfeito.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full rounded-full border border-red-500/30 px-4 py-2.5 text-sm font-semibold text-red-300 hover:bg-red-500/10">Excluir lead (LGPD)</button>
                </form>
            @endcan
        </aside>
    </div>
@endsection
