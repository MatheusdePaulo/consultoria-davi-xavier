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
                <p class="adm-muted mt-1">Cada mudança entra nas métricas do dia em "Quando". Ao agendar, o dia da call vira o próximo follow-up.</p>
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
                    <div x-cloak x-show="stage" x-transition class="mt-3 grid gap-3 sm:items-end" :class="stage === '{{ \App\Domain\Leads\Enums\LeadStage::Scheduled->value }}' ? 'sm:grid-cols-[180px_180px_1fr_auto]' : 'sm:grid-cols-[180px_1fr_auto]'">
                        <div>
                            <label for="f-occurred" class="adm-label">Quando</label>
                            <input id="f-occurred" type="date" name="occurred_on" value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="adm-input [color-scheme:dark]">
                        </div>
                        <template x-if="stage === '{{ \App\Domain\Leads\Enums\LeadStage::Scheduled->value }}'">
                            <div>
                                <label for="f-call-on" class="adm-label">Dia da call</label>
                                <input id="f-call-on" type="date" name="call_on" min="{{ today()->format('Y-m-d') }}" class="adm-input [color-scheme:dark]">
                            </div>
                        </template>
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
                            {{ $lead->went_through_followup ? '(o lead passou por follow-up)' : '' }} e entra no Fat. Bruto. O lead vira aluno com as parcelas, e o que já foi pago entra no Fat. Caixa.
                        </p>
                        @if ($plans->isEmpty())
                            <p class="adm-muted mt-3">
                                Nenhum plano ativo.
                                @can('manage-settings') <a href="{{ route('admin.plans.index') }}" class="text-davi-red hover:underline">Cadastre um plano</a> primeiro. @endcan
                            </p>
                        @else
                            @php
                                $planPrices = $plans->mapWithKeys(fn ($plan) => [$plan->id => number_format($plan->price_cents / 100, 2, ',', '.')]);
                                $firstPlan = $plans->first();
                            @endphp
                            <form method="POST" action="{{ route('admin.leads.sales.store', $lead) }}" class="mt-3 grid gap-3 sm:grid-cols-2 2xl:grid-cols-3"
                                  x-data="{ prices: @js($planPrices), amount: @js(old('amount', number_format($firstPlan->price_cents / 100, 2, ',', '.'))), terms: @js(old('payment_terms', 'upfront')), method: @js(old('method', 'pix')) }">
                                @csrf
                                <div>
                                    <label for="f-plan" class="adm-label">Plano</label>
                                    <select id="f-plan" name="plan_id" class="adm-input" @change="amount = prices[$event.target.value]">
                                        @foreach ($plans as $plan)
                                            <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>{{ $plan->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('plan_id') <p class="adm-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="f-amount" class="adm-label">Valor total (R$)</label>
                                    <input id="f-amount" name="amount" x-model="amount" inputmode="decimal" placeholder="3.200,00" required @class(['adm-input', '!border-red-500' => $errors->has('amount')])>
                                    @error('amount') <p class="adm-error">{{ $message }}</p> @enderror
                                </div>
                                <x-admin.field name="sold_on" label="Data da venda" type="date" :value="today()->format('Y-m-d')" class="[color-scheme:dark]" required />

                                <fieldset>
                                    <legend class="adm-label">Pagamento</legend>
                                    <div class="grid grid-cols-2 gap-2">
                                        @foreach (\App\Domain\Leads\Enums\PaymentTerms::cases() as $option)
                                            <label class="flex h-12 cursor-pointer items-center justify-center rounded-xl border text-sm font-semibold transition"
                                                   :class="terms === '{{ $option->value }}' ? 'border-davi-red bg-davi-red/15 text-white' : 'border-white/10 text-davi-silver hover:border-white/30'">
                                                <input type="radio" name="payment_terms" value="{{ $option->value }}" x-model="terms" class="sr-only"> {{ $option->label() }}
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                <fieldset>
                                    <legend class="adm-label">Forma</legend>
                                    <div class="grid grid-cols-2 gap-2">
                                        @foreach ([\App\Domain\Students\Enums\PaymentMethod::Pix, \App\Domain\Students\Enums\PaymentMethod::CreditCard] as $option)
                                            <label class="flex h-12 cursor-pointer items-center justify-center rounded-xl border text-sm font-semibold transition"
                                                   :class="method === '{{ $option->value }}' ? 'border-davi-red bg-davi-red/15 text-white' : 'border-white/10 text-davi-silver hover:border-white/30'">
                                                <input type="radio" name="method" value="{{ $option->value }}" x-model="method" class="sr-only"> {{ $option === \App\Domain\Students\Enums\PaymentMethod::CreditCard ? 'Cartão' : $option->label() }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('method') <p class="adm-error">{{ $message }}</p> @enderror
                                </fieldset>

                                <template x-if="terms === 'installments'">
                                    <div>
                                        <label for="f-installments" class="adm-label">Parcelas</label>
                                        <input id="f-installments" name="installments" type="number" min="2" max="24" value="{{ old('installments', 12) }}" required class="adm-input">
                                        @error('installments') <p class="adm-error">{{ $message }}</p> @enderror
                                    </div>
                                </template>
                                <template x-if="terms === 'installments' && method === 'pix'">
                                    <div class="contents">
                                        <div>
                                            <label for="f-down-payment" class="adm-label">Entrada (R$, opcional)</label>
                                            <input id="f-down-payment" name="down_payment" value="{{ old('down_payment') }}" inputmode="decimal" placeholder="800,00" @class(['adm-input', '!border-red-500' => $errors->has('down_payment')])>
                                            @error('down_payment') <p class="adm-error">{{ $message }}</p> @enderror
                                            <p class="adm-hint">Paga na venda. O restante é dividido nas parcelas.</p>
                                        </div>
                                        <x-admin.field name="first_due_on" label="1º vencimento" type="date" :value="old('first_due_on', today()->format('Y-m-d'))" class="[color-scheme:dark]" required hint="As outras vencem no mesmo dia dos meses seguintes." />
                                        <label class="flex items-center gap-2 self-center text-sm">
                                            <input type="checkbox" name="first_paid" value="1" @checked(old('first_paid')) class="h-4 w-4 accent-davi-red"> 1ª parcela já paga na venda
                                        </label>
                                    </div>
                                </template>
                                <p x-show="terms === 'installments' && method === 'credit_card'" x-cloak class="adm-hint self-center sm:col-span-2 2xl:col-span-1">
                                    No cartão parcelado o valor cheio cai no dia seguinte à venda (a operadora antecipa). Entra inteiro no Fat. Caixa desse dia, sem parcelas nos meses seguintes.
                                </p>

                                <div class="sm:col-span-2 2xl:col-span-3"><button type="submit" class="adm-btn h-12">Registrar venda</button></div>
                            </form>
                        @endif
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
                                <li>
                                    <p class="flex justify-between gap-3">
                                        <span>{{ $sale->sold_on->format('d/m/Y') }} · {{ $sale->type->label() }}@if ($summary = $sale->membership?->paymentSummary()) · {{ $summary }}@endif</span>
                                        <span class="font-semibold text-white">{{ \App\Domain\Core\Support\Money::format($sale->amount_cents) }}</span>
                                    </p>
                                    @if ($sale->membership && $sale->membership->payments->count() > 1)
                                        @include('admin.leads.partials.installments', ['payments' => $sale->membership->payments, 'chargeUrl' => fn ($payment) => $lead->whatsappUrl($payment->chargeMessage($pixChargeTemplate, $pixKey))])
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($lead->student)
                            <a href="{{ route('admin.students.show', $lead->student) }}" class="mt-3 inline-block text-sm text-davi-red hover:underline">Dar baixa nas parcelas em Alunos →</a>
                        @endif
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
