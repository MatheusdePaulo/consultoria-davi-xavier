@extends('pages.legal.layout')

@section('title', 'Termos de uso | TEAM DXavier')
@section('canonical', app(\App\Domain\Site\Seo::class)->url('terms'))
@section('meta_description', 'Termos de uso do site e do chat da consultoria do Davi Xavier.')
@section('heading', 'Termos de uso')

@section('body')
    <p>Ao usar este site e o chat Mini Xavier, você concorda com estes termos. Se não concordar, não use o site.</p>

    <h2>1. O que é este site</h2>
    <p>Este site apresenta a consultoria de evolução física <strong>{{ $company['name'] }}</strong>, de <strong>{{ $company['owner'] }}</strong>, e facilita o primeiro contato. A contratação, os valores e as condições do acompanhamento são combinados diretamente com o Davi.</p>

    <h2>2. O chat é uma inteligência artificial</h2>
    <p>O Mini Xavier é um assistente virtual automático e pode errar. As respostas são informativas e <strong>não substituem</strong> o acompanhamento do Davi, nem orientação médica, nutricional ou de outro profissional de saúde. Não monta dieta nem treino. Em caso de condição de saúde, consulte o seu médico.</p>

    <h2>3. Resultados</h2>
    <p>Os resultados variam de pessoa para pessoa e dependem de fatores individuais, como rotina, histórico e constância. Os antes/depois e depoimentos publicados são de alunos reais, com autorização, e não são promessa de resultado.</p>

    <h2>4. Uso correto</h2>
    <ul>
        <li>Não use o site ou o chat para enviar conteúdo ofensivo, ilegal ou dados de outras pessoas.</li>
        <li>Não tente burlar os limites de uso, acessar áreas restritas ou atrapalhar o funcionamento do site.</li>
        <li>Informe dados verdadeiros ao deixar seu contato.</li>
    </ul>

    <h2>5. Conteúdo</h2>
    <p>Textos, imagens, marca e materiais do site pertencem à consultoria ou são usados com autorização. Não copie nem reutilize sem permissão.</p>

    <h2>6. Privacidade</h2>
    <p>O uso dos seus dados segue a <a href="{{ route('privacy') }}">Política de privacidade</a>.</p>

    <h2>7. Alterações e contato</h2>
    <p>Estes termos podem ser atualizados; a data no topo mostra a versão em vigor. Dúvidas: @if ($company['whatsapp'] !== '#')<a href="{{ $company['whatsapp'] }}" target="_blank" rel="noopener">WhatsApp</a>@else WhatsApp @endif{{ $company['email'] ? ' ou '.$company['email'] : '' }}. Fica eleito o foro do domicílio do usuário, conforme o Código de Defesa do Consumidor.</p>
@endsection
