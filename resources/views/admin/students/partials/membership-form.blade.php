{{-- Abrir período (primeiro ou renovação). Escolher o plano preenche valor e parcelas sugeridos. Pagamento igual ao da venda do lead. --}}
@php
    $planOptions = $plans->mapWithKeys(fn ($plan) => [$plan->id => ['price' => number_format($plan->price_cents / 100, 2, ',', '.'), 'installments' => max(2, $plan->installments)]]);
    $first = $plans->first();
@endphp

@if ($plans->isEmpty())
    <p class="adm-muted mt-3">
        Nenhum plano ativo.
        @can('manage-settings') <a href="{{ route('admin.plans.index') }}" class="text-davi-red hover:underline">Cadastre um plano</a> primeiro. @endcan
    </p>
@else
    <form method="POST" action="{{ route('admin.students.memberships.store', $student) }}" class="mt-4 grid gap-3 sm:grid-cols-2 2xl:grid-cols-3"
          x-data="{ plans: @js($planOptions), price: @js(old('price', $first ? number_format($first->price_cents / 100, 2, ',', '.') : '')), installments: {{ (int) old('installments', max(2, $first?->installments ?? 12)) }}, terms: @js(old('payment_terms', 'upfront')), method: @js(old('method', 'pix')) }">
        @csrf
        <div>
            <label for="f-plan" class="adm-label">Plano</label>
            <select id="f-plan" name="plan_id" class="adm-input" @change="price = plans[$event.target.value].price; installments = plans[$event.target.value].installments">
                @foreach ($plans as $plan)
                    <option value="{{ $plan->id }}" @selected((string) old('plan_id') === (string) $plan->id)>{{ $plan->name }} ({{ $plan->duration_months }} {{ $plan->duration_months === 1 ? 'mês' : 'meses' }})</option>
                @endforeach
            </select>
            @error('plan_id') <p class="adm-error">{{ $message }}</p> @enderror
        </div>
        <x-admin.field name="starts_on" label="Início" type="date" :value="$startsOn->format('Y-m-d')" class="[color-scheme:dark]" required />
        <div>
            <label for="f-price" class="adm-label">Valor total (R$)</label>
            <input id="f-price" name="price" x-model="price" inputmode="decimal" required @class(['adm-input', '!border-red-500' => $errors->has('price')])>
            @error('price') <p class="adm-error">{{ $message }}</p> @enderror
        </div>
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
            @error('payment_terms') <p class="adm-error">{{ $message }}</p> @enderror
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
                <input id="f-installments" name="installments" type="number" min="2" max="24" x-model="installments" required class="adm-input">
                @error('installments') <p class="adm-error">{{ $message }}</p> @enderror
            </div>
        </template>
        <template x-if="terms === 'installments' && method === 'pix'">
            <div class="contents">
                <div>
                    <label for="f-down-payment" class="adm-label">Entrada (R$, opcional)</label>
                    <input id="f-down-payment" name="down_payment" value="{{ old('down_payment') }}" inputmode="decimal" placeholder="800,00" @class(['adm-input', '!border-red-500' => $errors->has('down_payment')])>
                    @error('down_payment') <p class="adm-error">{{ $message }}</p> @enderror
                    <p class="adm-hint">Paga no início. O restante é dividido nas parcelas.</p>
                </div>
                <x-admin.field name="first_due_on" label="1º vencimento" type="date" :value="old('first_due_on', $startsOn->format('Y-m-d'))" class="[color-scheme:dark]" required hint="As outras vencem no mesmo dia dos meses seguintes." />
                <label class="flex items-center gap-2 self-center text-sm">
                    <input type="checkbox" name="first_paid" value="1" @checked(old('first_paid')) class="h-4 w-4 accent-davi-red"> 1ª parcela já paga no início
                </label>
            </div>
        </template>
        <p x-show="terms === 'upfront'" x-cloak class="adm-hint self-center">O valor entra no Fat. Caixa do dia do início.</p>
        <p x-show="terms === 'installments' && method === 'credit_card'" x-cloak class="adm-hint self-center">
            No cartão parcelado o valor cheio cai no dia seguinte ao início (a operadora antecipa). Entra inteiro no Fat. Caixa desse dia, sem parcelas nos meses seguintes.
        </p>
        <div class="sm:col-span-2 2xl:col-span-3"><button type="submit" class="adm-btn">{{ $submitLabel }}</button></div>
    </form>
@endif
