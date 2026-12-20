@extends('layouts.admin')

@section('title', $student->name)

@php use App\Domain\Core\Support\Money; @endphp

@section('content')
    <a href="{{ route('admin.students.index') }}" class="text-sm text-davi-silver hover:text-white">← Alunos</a>

    <div class="mt-2 mb-5 flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="adm-title break-words">{{ $student->name }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="adm-badge {{ $student->status->badgeClasses() }}">{{ $student->status->label() }}</span>
                @if ($student->lead)
                    <a href="{{ route('admin.leads.show', $student->lead) }}" class="adm-badge bg-white/5 text-davi-silver hover:text-white">Veio do lead →</a>
                @endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($student->whatsappUrl())
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="adm-btn" :aria-expanded="open">WhatsApp</button>
                    <div x-cloak x-show="open" x-transition class="absolute left-0 z-20 mt-2 flex w-64 sm:left-auto sm:right-0 flex-col gap-1 rounded-xl border border-white/10 bg-[#0b0b0b] p-2 shadow-xl">
                        @foreach ($templates as $label => $template)
                            <a href="{{ $student->whatsappUrl($template) }}" target="_blank" rel="noopener" class="rounded-lg px-3 py-2 text-sm hover:bg-white/5">{{ $label }}</a>
                        @endforeach
                        <a href="{{ $student->whatsappUrl() }}" target="_blank" rel="noopener" class="rounded-lg px-3 py-2 text-sm hover:bg-white/5">Sem mensagem</a>
                    </div>
                </div>
            @endif
            <a href="{{ route('admin.students.edit', $student) }}" class="adm-btn-ghost">Editar</a>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-[1fr_360px]">
        <div class="flex min-w-0 flex-col gap-4">
            {{-- Período atual --}}
            @if ($current)
                @php
                    $days = $current->daysLeft();
                    $total = max(1, $current->starts_on->diffInDays($current->ends_on));
                    $elapsed = min(100, max(0, round($current->starts_on->diffInDays(today(), false) / $total * 100)));
                @endphp
                <section @class(['adm-card', 'adm-card-accent' => $renewalSoon]) x-data="{ renew: {{ $errors->any() && ! $errors->has('new_price') ? 'true' : 'false' }}, fixPrice: {{ $errors->has('new_price') ? 'true' : 'false' }} }">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs text-davi-silver">{{ $current->kind->label() }}</p>
                            <h2 class="adm-subtitle">{{ $current->plan_name }}</h2>
                            <p class="mt-1 text-sm">{{ $current->starts_on->format('d/m/Y') }} → {{ $current->ends_on->format('d/m/Y') }}
                                @if ($canSeeMoney)
                                    · <span class="text-white">{{ Money::format($current->price_cents) }}</span>
                                    <button type="button" @click="fixPrice = !fixPrice" class="ml-1 text-xs text-davi-silver underline hover:text-white" :aria-expanded="fixPrice">corrigir valor</button>
                                @endif
                            </p>
                            @if ($canSeeMoney)
                                <form x-cloak x-show="fixPrice" x-transition method="POST" action="{{ route('admin.students.memberships.price', [$student, $current]) }}" class="mt-3 flex flex-wrap items-start gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <input name="new_price" value="{{ old('new_price', number_format($current->price_cents / 100, 2, ',', '.')) }}" inputmode="decimal" required aria-label="Valor total correto (R$)" @class(['adm-input !h-10 !w-40', '!border-red-500' => $errors->has('new_price')])>
                                        @error('new_price') <p class="adm-error">{{ $message }}</p> @enderror
                                    </div>
                                    <button type="submit" class="adm-btn !h-10 !px-4">Salvar e recalcular</button>
                                    <p class="adm-hint w-full">As parcelas são divididas de novo com o valor certo (a entrada não muda). Datas e baixas continuam iguais. Se veio de venda do lead, o Fat. Bruto também é corrigido.</p>
                                </form>
                            @endif
                        </div>
                        <span @class(['adm-badge', 'bg-red-500/15 text-red-300' => $days < 0, 'bg-amber-500/15 text-amber-300' => $days >= 0 && $renewalSoon, 'bg-white/5 text-davi-silver' => ! $renewalSoon])>
                            {{ $days < 0 ? 'Terminou há '.abs($days).' dia(s)' : ($days === 0 ? 'Termina hoje' : 'Faltam '.$days.' dia(s)') }}
                        </span>
                    </div>
                    <div class="mt-3 h-2 rounded-full bg-white/5" role="img" aria-label="{{ $elapsed }}% do período">
                        <div class="h-full rounded-full bg-gradient-to-r from-davi-red-dark to-davi-red" style="width: {{ $elapsed }}%"></div>
                    </div>

                    @if ($canSeeMoney)
                        <button type="button" @click="renew = !renew" class="mt-4 text-sm font-semibold text-davi-red hover:underline" :aria-expanded="renew">
                            {{ $renewalSoon ? 'Renovar agora' : 'Registrar renovação' }}
                        </button>
                        <div x-cloak x-show="renew" x-transition>
                            @include('admin.students.partials.membership-form', ['startsOn' => $nextStart, 'submitLabel' => 'Registrar renovação'])
                        </div>
                    @endif
                </section>

                {{-- Parcelas --}}
                @if ($canSeeMoney)
                    <section class="adm-card">
                        <h2 class="adm-subtitle">Parcelas</h2>
                        <p class="adm-muted mt-1">Parcela paga entra no Fat. Caixa do dia do pagamento. @if ($current->card_installments) Passou {{ $current->card_installments }}x no cartão: o valor cheio cai no dia seguinte (a operadora antecipa). @endif</p>
                        @error('paid_on') <p class="adm-error">{{ $message }}</p> @enderror
                        <ul class="mt-3 flex flex-col divide-y divide-white/5">
                            @foreach ($current->payments as $payment)
                                @php $state = $payment->status(); @endphp
                                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 py-3 text-sm">
                                    <span class="w-16 font-semibold text-white">{{ $payment->label() }}</span>
                                    <span class="w-28">{{ $payment->due_on->format('d/m/Y') }}</span>
                                    <span class="w-28 font-semibold tabular-nums text-white">{{ Money::format($payment->amount_cents) }}</span>
                                    <span class="adm-badge {{ $state->badgeClasses() }}">{{ $state->label() }}</span>

                                    <div class="ml-auto">
                                        @if ($payment->paid_on)
                                            <form method="POST" action="{{ route('admin.payments.revert', $payment) }}" class="flex items-center gap-3" onsubmit="return confirm('Desfazer a baixa desta parcela?')">
                                                @csrf
                                                @method('DELETE')
                                                <span class="text-xs text-davi-silver">{{ $payment->paid_on->format('d/m') }} · {{ $payment->method?->label() }}</span>
                                                <button type="submit" class="text-xs text-davi-silver underline hover:text-white">desfazer</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.payments.receive', $payment) }}" class="flex flex-wrap items-center gap-2">
                                                @if ($payment->isChargeable() && ($chargeUrl = $student->whatsappUrl($payment->chargeMessage($pixChargeTemplate, $pixKey))))
                                                    <a href="{{ $chargeUrl }}" target="_blank" rel="noopener" class="adm-btn-ghost !h-9 !px-4">Cobrar</a>
                                                @endif
                                                @csrf
                                                <input type="date" name="paid_on" value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" aria-label="Data do pagamento" class="adm-input !h-9 !w-auto !px-3 text-sm [color-scheme:dark]">
                                                <select name="method" aria-label="Forma de pagamento" class="adm-input !h-9 !w-auto !px-3 text-sm">
                                                    @foreach ($methods as $method)
                                                        <option value="{{ $method->value }}">{{ $method->label() }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="adm-btn !h-9 !px-4">Dar baixa</button>
                                            </form>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @else
                <section class="adm-card adm-card-accent">
                    <h2 class="adm-subtitle">Abrir o primeiro período</h2>
                    @if ($canSeeMoney)
                        <p class="adm-muted mt-1">Escolha o plano: as parcelas são geradas sozinhas.</p>
                        @include('admin.students.partials.membership-form', ['startsOn' => $nextStart, 'submitLabel' => 'Abrir período'])
                    @else
                        <p class="adm-muted mt-1">O período (plano e pagamentos) é aberto pelo Davi.</p>
                    @endif
                </section>
            @endif

            {{-- Períodos anteriores (recolhido para não poluir) --}}
            @if ($previous->isNotEmpty())
                <details class="adm-card group">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <span class="adm-subtitle">Períodos anteriores ({{ $previous->count() }})</span>
                        <span class="text-davi-silver transition group-open:rotate-180" aria-hidden="true">▾</span>
                    </summary>
                    <ul class="mt-3 flex flex-col divide-y divide-white/5 text-sm">
                        @foreach ($previous as $membership)
                            <li class="flex flex-wrap justify-between gap-2 py-2.5">
                                <span>{{ $membership->plan_name }} · {{ $membership->starts_on->format('d/m/Y') }} → {{ $membership->ends_on->format('d/m/Y') }}</span>
                                @if ($canSeeMoney)
                                    @php $open = $membership->payments->whereNull('paid_on')->count(); @endphp
                                    <span class="text-davi-silver">{{ Money::format($membership->price_cents) }} @if ($open) · <span class="text-amber-300">{{ $open }} em aberto</span> @endif</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif

            @include('admin.students.partials.photos')
        </div>

        <aside class="flex flex-col gap-4">
            <section class="adm-card">
                <h2 class="adm-subtitle">Contato</h2>
                <dl class="mt-3 grid gap-3 text-sm">
                    <div><dt class="text-davi-silver">WhatsApp</dt><dd class="text-white">{{ \App\Domain\Leads\Support\Phone::format($student->phone) ?: '—' }}</dd></div>
                    <div><dt class="text-davi-silver">Instagram</dt><dd class="text-white">{{ $student->instagram ?: '—' }}</dd></div>
                    <div><dt class="text-davi-silver">E-mail</dt><dd class="break-all text-white">{{ $student->email ?: '—' }}</dd></div>
                    <div><dt class="text-davi-silver">Objetivo</dt><dd class="text-white">{{ $student->goal ?: '—' }}</dd></div>
                    @if ($student->notes)
                        <div><dt class="text-davi-silver">Observações</dt><dd class="whitespace-pre-line text-white">{{ $student->notes }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($student->results->isNotEmpty())
                <section class="adm-card">
                    <h2 class="adm-subtitle">Antes/depois</h2>
                    <ul class="mt-3 flex flex-col gap-4">
                        @foreach ($student->results as $result)
                            <li>
                                <a href="{{ route('admin.results.show', $result) }}" class="block overflow-hidden rounded-xl bg-black transition hover:opacity-90" title="Abrir o antes/depois">
                                    @if ($result->composite_path)
                                        <img src="{{ route('admin.results.file', [$result, 'montagem']) }}" alt="Antes e depois — {{ $result->display_name }}" loading="lazy" class="aspect-[1095/795] w-full bg-black object-cover">
                                    @else
                                    <div @class(['grid gap-px', 'grid-cols-2' => ! $result->isSinglePhoto()])>
                                        @foreach ($result->isSinglePhoto() ? ['antes'] : ['antes', 'depois'] as $file)
                                            <img src="{{ route('admin.results.file', [$result, $file]) }}" alt="{{ $file === 'antes' ? 'Antes' : 'Depois' }} — {{ $result->display_name }}" loading="lazy"
                                                 @class(['w-full bg-black', 'aspect-[3/2] object-cover' => $result->isSinglePhoto(), 'aspect-[3/4] object-cover' => ! $result->isSinglePhoto()])>
                                        @endforeach
                                    </div>
                                    @endif
                                </a>
                                <p class="mt-2 text-sm font-semibold text-white">{{ $result->display_name }}@if ($result->period_label) <span class="font-normal text-davi-silver">· {{ $result->period_label }}</span>@endif</p>

                                @if ($result->isOnSite())
                                    @can('update', $result)
                                        <form method="POST" action="{{ route('admin.results.status.update', $result) }}" class="mt-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="from_student" value="1">
                                            <input type="hidden" name="status" value="{{ \App\Domain\Results\Enums\ResultStatus::Draft->value }}">
                                            <label class="flex cursor-pointer items-center gap-2 text-sm text-white">
                                                <input type="checkbox" checked onchange="this.form.submit()" class="h-4 w-4 accent-davi-red">
                                                Mostrar no site
                                            </label>
                                        </form>
                                    @endcan
                                @elseif ($result->isAuthorized())
                                    @can('approve', $result)
                                        <form method="POST" action="{{ route('admin.results.status.update', $result) }}" class="mt-2">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="from_student" value="1">
                                            <input type="hidden" name="status" value="{{ \App\Domain\Results\Enums\ResultStatus::Approved->value }}">
                                            <label class="flex cursor-pointer items-center gap-2 text-sm text-white">
                                                <input type="checkbox" onchange="this.form.submit()" class="h-4 w-4 accent-davi-red">
                                                Mostrar no site
                                            </label>
                                        </form>
                                    @else
                                        <p class="adm-hint">Fora do site. A aprovação para o site é feita pelo Davi.</p>
                                    @endcan
                                @else
                                    <p class="adm-hint">Fora do site: falta registrar a autorização de imagem. <a href="{{ route('admin.results.show', $result) }}" class="underline hover:text-white">Registrar</a></p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="adm-card flex flex-col gap-2">
                <h2 class="adm-subtitle mb-1">Atalhos</h2>
                <a href="{{ route('admin.results.create', ['aluno' => $student->id]) }}" class="adm-btn-ghost justify-start">+ Antes/depois</a>
                <a href="{{ route('admin.reviews.create', ['aluno' => $student->id]) }}" class="adm-btn-ghost justify-start">+ Avaliação</a>
            </section>

            @can('delete', $student)
                <form method="POST" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Excluir {{ addslashes($student->name) }} DEFINITIVAMENTE? Períodos e parcelas em aberto também serão apagados. Isso não pode ser desfeito.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full rounded-full border border-red-500/30 px-4 py-2.5 text-sm font-semibold text-red-300 hover:bg-red-500/10">Excluir aluno (LGPD)</button>
                </form>
            @endcan
        </aside>
    </div>
@endsection
