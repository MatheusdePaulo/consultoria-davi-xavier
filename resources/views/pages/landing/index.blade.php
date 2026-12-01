@extends('layouts.app')

@section('title', 'Davi Xavier — Consultoria esportiva')

@section('content')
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
