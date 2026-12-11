@extends('layouts.app')

{{-- Versão conservadora (sem "esportivo") enquanto o escopo profissional do Davi não é confirmado. --}}
@php
    $seo = app(\App\Domain\Site\Seo::class);
    $pageTitle = 'Acompanhamento Individual | TEAM DXavier – Ceará';
    $pageDescription = 'Conheça a TEAM DXavier, com foco em evolução física, proximidade e acompanhamento individual em Pindoretama, Cascavel e região.';
@endphp
@section('title', $pageTitle)
@section('meta_description', $pageDescription)
@section('robots', 'index, follow')
@section('canonical', $seo->url('landing'))

@push('head')
    <script type="application/ld+json">{!! $seo->jsonLd('landing', $pageTitle, $pageDescription) !!}</script>
@endpush

@section('content')
    @php
        // Dados que vêm do painel (Configurações, Resultados e Avaliações). As seções usam essas variáveis.
        $siteContent = app(\App\Domain\Site\SiteContent::class);
        $whatsappUrl = $siteContent->whatsappUrl();
    @endphp
    @include('pages.landing.sections.hero')
    @include('pages.landing.sections.resultados')
    @include('pages.landing.sections.sobre')
    @include('pages.landing.sections.servicos')
    @include('pages.landing.sections.depoimentos')
    @include('pages.landing.sections.motivacao')
    @include('pages.landing.sections.footer')

    {{-- as próximas seções entram aqui, na ordem do Figma --}}

    {{-- Botão flutuante do chatbot (fixo no canto da tela) --}}
    @include('pages.landing.chat-flutuante')
@endsection
