{{-- Parcelas da venda, no lead: situação de cada uma e "Cobrar" (WhatsApp) nas de Pix em aberto. A baixa é feita em Alunos. --}}
<ul class="mt-2 flex flex-col divide-y divide-white/5 rounded-xl border border-white/10 px-3">
    @foreach ($payments as $payment)
        @php $state = $payment->status(); @endphp
        <li class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2 text-xs">
            <span class="w-10 font-semibold text-white">{{ $payment->installment }}/{{ $payment->installments }}</span>
            <span class="w-20 text-davi-silver">{{ $payment->due_on->format('d/m/Y') }}</span>
            <span class="w-24 font-semibold tabular-nums text-white">{{ \App\Domain\Core\Support\Money::format($payment->amount_cents) }}</span>
            <span class="adm-badge {{ $state->badgeClasses() }}">{{ $state->label() }}</span>
            @if ($payment->isChargeable() && ($url = $chargeUrl($payment)))
                <a href="{{ $url }}" target="_blank" rel="noopener" class="ml-auto font-semibold text-davi-red hover:underline">Cobrar</a>
            @endif
        </li>
    @endforeach
</ul>
