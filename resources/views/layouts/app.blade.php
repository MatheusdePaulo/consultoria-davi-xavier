<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    {{-- SEO: cada página define title, meta_description, robots e (se indexável) canonical. Ver App\Domain\Site\Seo. --}}
    <title>@yield('title', 'TEAM DXavier')</title>
    <meta name="description" content="@yield('meta_description', 'TEAM DXavier — acompanhamento individual com Davi Xavier.')">
    <meta name="robots" content="@yield('robots', 'index, follow')">

    @hasSection('canonical')
        @php $ogImage = app(\App\Domain\Site\Seo::class)->ogImage(); @endphp
        <link rel="canonical" href="@yield('canonical')">

        {{-- Compartilhamento (WhatsApp, Instagram, Facebook, X) --}}
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="TEAM DXavier">
        <meta property="og:locale" content="pt_BR">
        <meta property="og:title" content="@yield('og_title', View::yieldContent('title'))">
        <meta property="og:description" content="@yield('meta_description')">
        <meta property="og:url" content="@yield('canonical')">
        <meta property="og:image" content="{{ $ogImage['url'] }}">
        <meta property="og:image:width" content="{{ $ogImage['width'] }}">
        <meta property="og:image:height" content="{{ $ogImage['height'] }}">
        <meta property="og:image:alt" content="Davi Xavier, fundador da TEAM DXavier">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="@yield('og_title', View::yieldContent('title'))">
        <meta name="twitter:description" content="@yield('meta_description')">
        <meta name="twitter:image" content="{{ $ogImage['url'] }}">
        <meta name="twitter:image:alt" content="Davi Xavier, fundador da TEAM DXavier">
    @endif

    {{-- Favicon --}}
    <link rel="icon" href="{{ asset('images/favicon.ico') }}" type="image/x-icon">

    {{-- Vite Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')
</head>
<body class="min-h-screen">

    @yield('content')

    @stack('scripts')
</body>
</html>
