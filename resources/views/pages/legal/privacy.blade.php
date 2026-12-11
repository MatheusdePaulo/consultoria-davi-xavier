@extends('pages.legal.layout')

@section('title', 'Política de privacidade | TEAM DXavier')
@section('canonical', app(\App\Domain\Site\Seo::class)->url('privacy'))
@section('meta_description', 'Como a consultoria do Davi Xavier coleta, usa e protege os seus dados pessoais (LGPD).')
@section('kicker', 'LGPD')
@section('heading', 'Política de privacidade')

@section('body')
    <p>Esta política explica quais dados pessoais a consultoria <strong>{{ $company['name'] }}</strong>, de <strong>{{ $company['owner'] }}</strong>, coleta neste site e no atendimento, para que eles são usados e como você pode exercer seus direitos, conforme a Lei Geral de Proteção de Dados (Lei nº 13.709/2018 — LGPD).</p>

    <h2>1. Quem cuida dos seus dados</h2>
    @php
        $channels = ['a página <a href="'.e(route('privacy.request')).'">Exclusão de dados (LGPD)</a>'];
        if ($company['email']) { $channels[] = 'o e-mail <a href="mailto:'.e($company['email']).'">'.e($company['email']).'</a>'; }
        if ($company['whatsapp'] !== '#') { $channels[] = 'o <a href="'.e($company['whatsapp']).'" target="_blank" rel="noopener">WhatsApp</a>'; }
        $lastChannel = array_pop($channels);
    @endphp
    <p>O controlador dos dados é {{ $company['owner'] }}{{ $company['cnpj'] ? ', CNPJ '.$company['cnpj'] : '' }}. Para qualquer assunto sobre privacidade, use {!! $channels ? implode(', ', $channels).' ou '.$lastChannel : $lastChannel !!}.</p>

    <h2>2. Quais dados coletamos e para quê</h2>
    <ul>
        <li><strong>Chat do site (Mini Xavier):</strong> só depois que você concorda, coletamos nome, WhatsApp, objetivo, tipo de atendimento e rotina de treinos, para o Davi entrar em contato e entender o seu momento. Guardamos também a data, o IP e a versão do aceite, como prova do consentimento (LGPD, art. 7º, I).</li>
        <li><strong>Perguntas escritas no chat:</strong> são enviadas ao serviço de inteligência artificial do Google (Gemini) só para gerar a resposta. <strong>Não guardamos a conversa.</strong> Não escreva dados de saúde, documentos ou senhas no chat.</li>
        <li><strong>Contato pelo WhatsApp ou Instagram:</strong> as conversas ficam nesses aplicativos, sob as regras de privacidade da Meta.</li>
        <li><strong>Apoio para responder mensagens:</strong> para escrever respostas, o Davi pode enviar trechos de uma conversa ao Gemini (Google), junto com o seu primeiro nome e dados do atendimento, como a etapa da conversa ou parcelas em aberto. Nunca enviamos telefone, e-mail ou documentos, e o trecho não fica guardado no sistema.</li>
        <li><strong>Alunos:</strong> dados de cadastro, plano e pagamentos, para prestar o acompanhamento contratado e cumprir obrigações legais e fiscais (art. 7º, II e V).</li>
        <li><strong>Fotos de antes/depois e depoimentos:</strong> só são publicados com a sua autorização por escrito. As fotos ficam guardadas em área privada, sem dados de localização. Você pode retirar a autorização quando quiser, e elas saem do site.</li>
        <li><strong>Pedidos sobre seus dados:</strong> nome e contato informados na página de exclusão de dados, para atender e comprovar o atendimento do pedido.</li>
        <li><strong>Registros de acesso:</strong> endereço IP, data e hora, para segurança e para cumprir o Marco Civil da Internet.</li>
    </ul>

    <h2>3. Cookies</h2>
    <p>O site usa apenas cookies necessários para funcionar e para proteger os formulários. Não usamos cookies de publicidade nem de rastreamento. As fontes de texto são carregadas do Google Fonts, que recebe o seu IP ao carregar a página.</p>

    <h2>4. Com quem compartilhamos</h2>
    <p>Não vendemos nem alugamos seus dados. Eles passam apenas pelos serviços necessários para o site e o atendimento funcionarem: a hospedagem do site (Hostinger), o Google (inteligência artificial do chat e do apoio às respostas, e fontes) e a Meta (WhatsApp e Instagram). Alguns desses serviços podem tratar dados fora do Brasil, com as garantias previstas na LGPD (art. 33).</p>

    <h2>5. Por quanto tempo guardamos</h2>
    <p>Pelo tempo necessário para a finalidade de cada dado. Dados de alunos e pagamentos são mantidos pelo prazo exigido pela legislação fiscal. Registros de acesso, pelo prazo do Marco Civil da Internet. Fora desses casos, você pode pedir a exclusão a qualquer momento.</p>

    <h2>6. Segurança</h2>
    <p>O site usa conexão segura (HTTPS). O painel de gestão tem acesso restrito, com senha forte, limite de tentativas e registro de ações. A chave do serviço de inteligência artificial fica apenas no servidor.</p>

    <h2>7. Seus direitos</h2>
    <p>Você pode, a qualquer momento: confirmar se tratamos seus dados e acessá-los; corrigir dados incompletos ou errados; pedir a exclusão dos dados tratados com o seu consentimento; retirar o consentimento; e saber com quem os dados foram compartilhados (LGPD, art. 18). Faça o pedido em <a href="{{ route('privacy.request') }}">Exclusão de dados (LGPD)</a>: respondemos em até {{ config('dxavier.privacy.response_days') }} dias. Você também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).</p>

    <h2>8. Menores de idade</h2>
    <p>O chat e o atendimento são voltados a maiores de 18 anos. Menores de idade só são atendidos com o acompanhamento e a autorização de um responsável.</p>

    <h2>9. Mudanças nesta política</h2>
    <p>Esta política pode ser atualizada. A data no topo da página mostra a versão em vigor.</p>
@endsection
