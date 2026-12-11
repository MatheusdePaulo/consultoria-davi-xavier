{{-- Páginas legais (política, termos, exclusão de dados): mesmo visual do site, leitura simples. --}}
@extends('layouts.app')

{{-- $company e $updatedAt vêm do view composer em AppServiceProvider::configureViews(). --}}

@section('content')
    <header class="border-b border-white/10">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-4 px-5 py-4">
            <a href="{{ route('landing') }}" class="flex items-baseline gap-2" aria-label="Voltar para o site">
                <span class="font-poppins text-[9px] font-semibold uppercase tracking-[0.35em] text-davi-silver">Team</span>
                <span class="font-anton text-2xl uppercase leading-none text-white">DXavier</span>
            </a>
            <a href="{{ route('landing') }}" class="text-sm text-davi-silver hover:text-white">← Voltar para o site</a>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-5 py-10 sm:py-14">
        <p class="font-poppins text-[11px] font-medium uppercase tracking-[0.2em] text-davi-red">@yield('kicker', 'Informações')</p>
        <h1 class="mt-2 font-anton text-4xl uppercase leading-tight text-white sm:text-5xl">@yield('heading')</h1>
        <p class="mt-3 text-sm text-davi-silver">Atualizado em {{ $updatedAt }}</p>

        <div class="legal mt-8 font-body text-[15px] leading-7 text-davi-text
                    [&_h2]:mt-10 [&_h2]:mb-3 [&_h2]:font-poppins [&_h2]:text-lg [&_h2]:font-semibold [&_h2]:text-white
                    [&_p]:mb-4 [&_ul]:mb-4 [&_ul]:list-disc [&_ul]:pl-5 [&_li]:mb-1.5 [&_strong]:text-white
                    [&_a]:text-davi-red [&_a]:underline-offset-2 hover:[&_a]:underline">
            @yield('body')
        </div>
    </main>

    <footer class="border-t border-white/10">
        <nav class="mx-auto flex max-w-4xl flex-wrap gap-x-6 gap-y-2 px-5 py-6 text-sm text-davi-silver" aria-label="Informações">
            <a href="{{ route('privacy') }}" class="hover:text-white">Política de privacidade</a>
            <a href="{{ route('privacy.request') }}" class="hover:text-white">Exclusão de dados (LGPD)</a>
            <a href="{{ route('terms') }}" class="hover:text-white">Termos de uso</a>
            <span class="sm:ml-auto">© {{ now()->year }} {{ $company['name'] }}</span>
        </nav>
    </footer>
@endsection
