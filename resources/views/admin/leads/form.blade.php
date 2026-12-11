@extends('layouts.admin')

@section('title', $lead->exists ? 'Editar lead' : 'Novo lead')

@section('content')
    <a href="{{ $lead->exists ? route('admin.leads.show', $lead) : route('admin.leads.index') }}" class="text-sm text-davi-silver hover:text-white">← {{ $lead->exists ? $lead->name : 'Leads' }}</a>
    <h1 class="adm-title mt-2 mb-6">{{ $lead->exists ? 'Editar lead' : 'Novo lead' }}</h1>

    <form method="POST" action="{{ $lead->exists ? route('admin.leads.update', $lead) : route('admin.leads.store') }}" class="grid gap-4 xl:grid-cols-2">
        @csrf
        @if ($lead->exists)
            @method('PUT')
        @endif

        <section class="adm-card grid content-start gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-admin.field name="name" label="Nome" :value="$lead->name" required /></div>
            <x-admin.field name="phone" label="WhatsApp" type="tel" :value="$lead->phone" placeholder="(85) 99999-0000" />
            <x-admin.field name="instagram" label="Instagram" :value="$lead->instagram" placeholder="@perfil" />
            <x-admin.field name="email" label="E-mail" type="email" :value="$lead->email" />
            <div>
                <label for="f-source" class="adm-label">Origem</label>
                <select id="f-source" name="source" class="adm-input">
                    @foreach ($sources as $source)
                        <option value="{{ $source->value }}" @selected(old('source', $lead->source?->value) === $source->value)>{{ $source->label() }}</option>
                    @endforeach
                </select>
                @error('source') <p class="adm-error">{{ $message }}</p> @enderror
            </div>

            @unless ($lead->exists)
                <div>
                    <label for="f-stage" class="adm-label">Etapa inicial</label>
                    <select id="f-stage" name="stage" class="adm-input">
                        @foreach ($initialStages as $stage)
                            <option value="{{ $stage->value }}" @selected(old('stage', 'new') === $stage->value)>{{ $stage->label() }}</option>
                        @endforeach
                    </select>
                    <p class="adm-hint">Ex.: já mandou a mensagem de boas-vindas? Escolha "Boas-vindas" — conta nas métricas de hoje.</p>
                    @error('stage') <p class="adm-error">{{ $message }}</p> @enderror
                </div>
            @endunless

            <div>
                <label for="f-potential" class="adm-label">Potencial</label>
                <select id="f-potential" name="potential" class="adm-input">
                    <option value="">—</option>
                    @foreach (\App\Domain\Leads\Enums\LeadPotential::cases() as $potential)
                        <option value="{{ $potential->value }}" @selected(old('potential', $lead->potential?->value) === $potential->value)>{{ $potential->label() }}</option>
                    @endforeach
                </select>
            </div>
        </section>

        <section class="adm-card grid content-start gap-4 sm:grid-cols-2">
            <x-admin.field name="next_step" label="Próximo passo" :value="$lead->next_step" placeholder="Ex.: marcar call de fechamento" />
            <x-admin.field name="next_followup_at" label="Próximo follow-up" type="date" :value="$lead->next_followup_at?->format('Y-m-d')" class="[color-scheme:dark]" />
            <x-admin.field name="objection" label="Objeção" :value="$lead->objection" placeholder="Ex.: insegurança, preço, tempo" />
            <div>
                <label for="f-owner" class="adm-label">Responsável</label>
                <select id="f-owner" name="owner_user_id" class="adm-input">
                    <option value="">—</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) old('owner_user_id', $lead->owner_user_id) === (string) $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($lead->exists)
                <x-admin.field name="lost_reason" label="Motivo da perda" :value="$lead->lost_reason" />
            @endif
            <div class="sm:col-span-2">
                <label for="f-notes" class="adm-label">Observações</label>
                <textarea id="f-notes" name="notes" rows="4" maxlength="2000" class="adm-input">{{ old('notes', $lead->notes) }}</textarea>
                <p class="adm-hint">Não registre aqui dados de saúde (peso, medidas, doenças).</p>
            </div>
        </section>

        <div class="flex flex-wrap gap-3 xl:col-span-2">
            <button type="submit" class="adm-btn">{{ $lead->exists ? 'Salvar alterações' : 'Cadastrar lead' }}</button>
            <a href="{{ $lead->exists ? route('admin.leads.show', $lead) : route('admin.leads.index') }}" class="adm-btn-ghost">Cancelar</a>
        </div>
    </form>
@endsection
