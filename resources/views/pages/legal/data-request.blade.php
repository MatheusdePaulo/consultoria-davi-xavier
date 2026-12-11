@extends('pages.legal.layout')

@section('title', 'Exclusão de dados (LGPD) | TEAM DXavier')
@section('canonical', app(\App\Domain\Site\Seo::class)->url('privacy.request'))
@section('meta_description', 'Peça a exclusão, o acesso ou a correção dos seus dados pessoais.')
@section('kicker', 'LGPD')
@section('heading', 'Exclusão de dados')

@section('body')
    @if (session('protocol'))
        <div class="mb-8 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-5 py-4" role="status">
            <p class="!mb-1 font-poppins font-semibold text-white">Pedido recebido — nº {{ session('protocol')['number'] }}</p>
            <p class="!mb-0 text-sm">Vamos confirmar que é você pelo contato informado e responder até <strong>{{ session('protocol')['due_on'] }}</strong>.</p>
        </div>
    @endif

    <p>Use este formulário para pedir a <strong>exclusão</strong>, o <strong>acesso</strong> ou a <strong>correção</strong> dos seus dados pessoais (LGPD, art. 18). Respondemos em até {{ config('dxavier.privacy.response_days') }} dias. Para sua segurança, vamos confirmar pelo WhatsApp ou e-mail informado que o pedido é seu antes de fazer qualquer mudança.</p>
    <p>Dados de pagamento de alunos podem precisar ser guardados pelo prazo da legislação fiscal, mesmo após o pedido. Veja a <a href="{{ route('privacy') }}">Política de privacidade</a>.</p>

    <form method="POST" action="{{ route('privacy.request.store') }}" class="mt-8 grid gap-5 rounded-2xl border border-white/10 bg-white/[0.03] p-5 sm:grid-cols-2 sm:p-7" novalidate>
        @csrf
        @php $field = 'w-full rounded-xl border border-white/15 bg-black/60 px-4 py-3 text-white placeholder:text-davi-silver/60 focus:border-davi-red focus:outline-none'; @endphp

        <fieldset class="sm:col-span-2">
            <legend class="mb-2 font-poppins text-sm font-semibold text-white">O que você quer?</legend>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach ($kinds as $kind)
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-white/15 px-4 py-3 text-sm has-[:checked]:border-davi-red has-[:checked]:bg-davi-red/10">
                        <input type="radio" name="kind" value="{{ $kind->value }}" @checked(old('kind', 'delete') === $kind->value) class="accent-davi-red">
                        {{ $kind->label() }}
                    </label>
                @endforeach
            </div>
            @error('kind') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </fieldset>

        <div class="sm:col-span-2">
            <label for="f-name" class="mb-1.5 block text-sm font-semibold text-white">Nome</label>
            <input id="f-name" name="name" value="{{ old('name') }}" maxlength="80" required autocomplete="name" class="{{ $field }}">
            @error('name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="f-phone" class="mb-1.5 block text-sm font-semibold text-white">WhatsApp com DDD</label>
            <input id="f-phone" name="phone" value="{{ old('phone') }}" inputmode="tel" autocomplete="tel" placeholder="(85) 90000-0000" class="{{ $field }}">
            @error('phone') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="f-email" class="mb-1.5 block text-sm font-semibold text-white">E-mail <span class="font-normal text-davi-silver">(ou)</span></label>
            <input id="f-email" name="email" type="email" value="{{ old('email') }}" maxlength="120" autocomplete="email" class="{{ $field }}">
            @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="f-details" class="mb-1.5 block text-sm font-semibold text-white">Detalhes <span class="font-normal text-davi-silver">(opcional)</span></label>
            <textarea id="f-details" name="details" rows="4" maxlength="1000" class="{{ $field }}" placeholder="Ex.: o que deve ser corrigido.">{{ old('details') }}</textarea>
            @error('details') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
        </div>

        {{-- Isca contra robôs: pessoas não veem este campo. --}}
        <div class="hidden" aria-hidden="true"><label>Site <input name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="sm:col-span-2">
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="confirm" value="1" @checked(old('confirm')) class="mt-1 h-4 w-4 accent-davi-red">
                <span>Confirmo que os dados são meus (ou que sou o responsável legal pela pessoa).</span>
            </label>
            @error('confirm') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            @error('website') <p class="mt-1 text-sm text-red-400">Não foi possível enviar.</p> @enderror
        </div>

        <div class="sm:col-span-2">
            <button type="submit" class="btn-primary h-12 w-full text-base sm:w-auto">Enviar pedido</button>
        </div>
    </form>
@endsection
