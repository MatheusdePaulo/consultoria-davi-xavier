{{-- Abrir período (primeiro ou renovação). Escolher o plano preenche valor e parcelas sugeridos. --}}
@php
    $planOptions = $plans->mapWithKeys(fn ($plan) => [$plan->id => ['price' => number_format($plan->price_cents / 100, 2, ',', '.'), 'installments' => $plan->installments]]);
    $first = $plans->first();
@endphp

@if ($plans->isEmpty())
    <p class="adm-muted mt-3">
        Nenhum plano ativo.
        @can('manage-settings') <a href="{{ route('admin.plans.index') }}" class="text-davi-red hover:underline">Cadastre um plano</a> primeiro. @endcan
    </p>
@else
    <form method="POST" action="{{ route('admin.students.memberships.store', $student) }}" class="mt-4 grid gap-3 sm:grid-cols-2 2xl:grid-cols-3"
          x-data="{ plans: @js($planOptions), price: @js(old('price', $first ? number_format($first->price_cents / 100, 2, ',', '.') : '')), installments: {{ (int) old('installments', $first?->installments ?? 1) }}, paid: {{ old('first_paid') ? 'true' : 'false' }} }">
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
        <div>
            <label for="f-installments" class="adm-label">Parcelas</label>
            <input id="f-installments" name="installments" type="number" min="1" max="24" x-model="installments" required class="adm-input">
            @error('installments') <p class="adm-error">{{ $message }}</p> @enderror
        </div>
        <x-admin.field name="first_due_on" label="1º vencimento" type="date" :value="$startsOn->format('Y-m-d')" class="[color-scheme:dark]" required hint="As outras vencem no mesmo dia dos meses seguintes." />
        <div class="flex flex-col justify-center gap-2">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="first_paid" value="1" x-model="paid" class="h-4 w-4 accent-davi-red"> 1ª parcela já paga hoje
            </label>
            <select name="method" x-show="paid" x-cloak class="adm-input" aria-label="Forma de pagamento">
                @foreach ($methods as $method)
                    <option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>
                @endforeach
            </select>
            @error('method') <p class="adm-error">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2 2xl:col-span-3"><button type="submit" class="adm-btn">{{ $submitLabel }}</button></div>
    </form>
@endif
