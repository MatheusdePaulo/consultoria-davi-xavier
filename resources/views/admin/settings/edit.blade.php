@extends('layouts.admin')

@section('title', 'Configurações')

@section('content')
    <h1 class="adm-title">Configurações</h1>
    <p class="adm-muted mt-1 mb-6">Tudo o que mudar aqui fica registrado na auditoria.</p>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-4">
        @csrf
        @method('PUT')

        <section class="adm-card">
            <h2 class="adm-subtitle">Dados da empresa</h2>
            <p class="adm-muted mt-1 mb-4">Usados no rodapé do site, nas mensagens e nos relatórios.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="company[name]" label="Nome da marca" :value="$settings['company.name']" required />
                <x-admin.field name="company[owner_name]" label="Responsável" :value="$settings['company.owner_name']" required />
                <x-admin.field name="company[whatsapp]" label="WhatsApp" type="tel" :value="$settings['company.whatsapp']" placeholder="+55 85 99999-9999" />
                <x-admin.field name="company[instagram]" label="Instagram" :value="$settings['company.instagram']" placeholder="@teamdxavier" />
                <x-admin.field name="company[email]" label="E-mail de contato" type="email" :value="$settings['company.email']" />
                <x-admin.field name="company[domain]" label="Domínio" :value="$settings['company.domain']" />
                <x-admin.field name="company[pix_key]" label="Chave Pix" :value="$settings['company.pix_key']" hint="Vai na mensagem de cobrança das parcelas no Pix." />
                <x-admin.field name="company[cnpj]" label="CNPJ (se houver)" :value="$settings['company.cnpj']" />
                <x-admin.field name="company[professional_registry]" label="Registro profissional (se houver)" :value="$settings['company.professional_registry']"
                               hint="Só preencha se existir (ex.: CREF). Não use título que ainda não tem." />
            </div>
        </section>

        <section class="adm-card">
            <h2 class="adm-subtitle">Textos de compliance</h2>
            <p class="adm-muted mt-1 mb-4">Avisos exibidos automaticamente no site e no chat.</p>
            <div class="flex flex-col gap-4">
                @foreach ([
                    'results_disclaimer' => ['Aviso abaixo dos resultados', 'Aparece sempre embaixo da galeria de antes/depois.'],
                    'testimonials_disclaimer' => ['Aviso dos depoimentos', 'Aparece junto da seção de depoimentos.'],
                    'chatbot_disclaimer' => ['Aviso do chatbot', 'Aparece no início e no rodapé do chat.'],
                ] as $field => [$label, $hint])
                    <div>
                        <label for="f-compliance-{{ $field }}" class="adm-label">{{ $label }}</label>
                        <textarea id="f-compliance-{{ $field }}" name="compliance[{{ $field }}]" rows="3" maxlength="500" required
                                  class="adm-input">{{ old("compliance.$field", $settings["compliance.$field"]) }}</textarea>
                        <p class="adm-hint">{{ $hint }}</p>
                        @error("compliance.$field") <p class="adm-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach

                <div>
                    <label for="f-compliance-forbidden_words" class="adm-label">Palavras que geram alerta</label>
                    <textarea id="f-compliance-forbidden_words" name="compliance[forbidden_words]" rows="4" class="adm-input">{{ implode("\n", (array) old('compliance.forbidden_words', $settings['compliance.forbidden_words'])) }}</textarea>
                    <p class="adm-hint">Uma por linha. Ao salvar textos do site com essas palavras, o painel avisa e pede confirmação.</p>
                    @error('compliance.forbidden_words') <p class="adm-error">{{ $message }}</p> @enderror
                    @error('compliance.forbidden_words.*') <p class="adm-error">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>

        <section class="adm-card">
            <h2 class="adm-subtitle">Termo de autorização de imagem</h2>
            <p class="adm-muted mt-1 mb-4">Impresso em Resultados → antes/depois. <code class="text-white">{nome}</code> vira o nome do aluno. Peça para um advogado revisar antes de usar.</p>
            <label for="f-image-term" class="sr-only">Termo de autorização de imagem</label>
            <textarea id="f-image-term" name="compliance[image_authorization_term]" rows="7" maxlength="3000" required class="adm-input">{{ old('compliance.image_authorization_term', $settings['compliance.image_authorization_term']) }}</textarea>
            @error('compliance.image_authorization_term') <p class="adm-error">{{ $message }}</p> @enderror
        </section>

        <section class="adm-card">
            <h2 class="adm-subtitle">Alunos</h2>
            <p class="adm-muted mt-1 mb-4">Quando o aluno passa a aparecer em "Renovações".</p>
            <x-admin.field name="students[renewal_notice_days]" label="Avisar quantos dias antes do fim do período" type="number" min="1" max="120" inputmode="numeric"
                           :value="$settings['students.renewal_notice_days']" required />
        </section>

        <section class="adm-card">
            <h2 class="adm-subtitle">Métricas</h2>
            <p class="adm-muted mt-1 mb-4">Como o mês é dividido em semanas nos relatórios (igual à planilha).</p>
            <x-admin.field name="metrics[week_ranges]" label="Semanas do mês" :value="$settings['metrics.week_ranges']" required
                           hint='Dias separados por vírgula. Comece no 1 e termine com "fim". Ex.: 1-4,5-11,12-18,19-25,26-fim' />
        </section>

        <div class="sticky bottom-0 -mx-4 flex gap-3 border-t border-white/10 bg-black/90 px-4 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:bg-transparent sm:p-0">
            <button type="submit" class="adm-btn">Salvar configurações</button>
        </div>
    </form>
@endsection
