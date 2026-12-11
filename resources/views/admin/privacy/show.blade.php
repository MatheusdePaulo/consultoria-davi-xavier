@extends('layouts.admin')

@section('title', 'Pedido LGPD')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.privacy.index') }}" class="text-sm text-davi-silver hover:text-white">← Pedidos LGPD</a>
            <h1 class="adm-title mt-1">{{ $dataRequest->kind->label() }}</h1>
            <p class="adm-muted mt-1">Pedido nº {{ str_pad((string) $dataRequest->id, 5, '0', STR_PAD_LEFT) }} · recebido em {{ $dataRequest->created_at->format('d/m/Y H:i') }}</p>
        </div>
        @if ($dataRequest->isOpen())
            <span @class(['adm-badge', 'bg-red-500/15 text-red-300' => $dataRequest->isLate(), 'bg-amber-500/15 text-amber-300' => ! $dataRequest->isLate()])>
                {{ $dataRequest->isLate() ? 'Atrasado' : 'Responder até' }} {{ $dataRequest->due_on->format('d/m/Y') }}
            </span>
        @else
            <span class="adm-badge {{ $dataRequest->status->badgeClasses() }}">{{ $dataRequest->status->label() }}</span>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="flex flex-col gap-4">
            <section class="adm-card">
                <h2 class="adm-subtitle">Quem pediu</h2>
                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-[120px_1fr]">
                    <dt class="text-davi-silver">Nome</dt><dd class="text-white">{{ $dataRequest->name }}</dd>
                    <dt class="text-davi-silver">WhatsApp</dt><dd class="text-white">{{ $dataRequest->phoneForDisplay() ?? '—' }}</dd>
                    <dt class="text-davi-silver">E-mail</dt><dd class="text-white break-all">{{ $dataRequest->email ?? '—' }}</dd>
                    @if ($dataRequest->details)
                        <dt class="text-davi-silver">Detalhes</dt><dd class="whitespace-pre-line text-white">{{ $dataRequest->details }}</dd>
                    @endif
                </dl>
                <p class="adm-hint mt-3">Antes de excluir ou enviar dados, confirme pelo WhatsApp/e-mail que é a própria pessoa.</p>
            </section>

            <section class="adm-card">
                <h2 class="adm-subtitle">Dados encontrados com esse contato</h2>
                <ul class="mt-3 flex flex-col gap-2 text-sm">
                    @foreach ($leads as $lead)
                        <li class="flex items-center justify-between gap-3">
                            <span>Lead: <strong class="text-white">{{ $lead->name }}</strong> <span class="text-davi-silver">· desde {{ $lead->created_at->format('d/m/Y') }}</span></span>
                            <a href="{{ route('admin.leads.show', $lead) }}" class="shrink-0 text-davi-red hover:underline">Abrir →</a>
                        </li>
                    @endforeach
                    @foreach ($students as $student)
                        <li class="flex items-center justify-between gap-3">
                            <span>Aluno: <strong class="text-white">{{ $student->name }}</strong></span>
                            <a href="{{ route('admin.students.show', $student) }}" class="shrink-0 text-davi-red hover:underline">Abrir →</a>
                        </li>
                    @endforeach
                    @if ($leads->isEmpty() && $students->isEmpty())
                        <li class="adm-muted">Nada com esse WhatsApp/e-mail. Procure pelo nome em Leads e Alunos antes de responder.</li>
                    @endif
                </ul>
                @if ($dataRequest->kind === \App\Domain\Privacy\Enums\DataRequestKind::Delete)
                    <p class="adm-hint mt-3">Para excluir, use o botão "Excluir" na ficha do lead/aluno. Parcelas já pagas continuam no caixa sem o nome (obrigação fiscal); fotos e termos de antes/depois são apagados junto com o resultado.</p>
                @endif
            </section>
        </div>

        <section class="adm-card">
            @if ($dataRequest->isOpen())
                <h2 class="adm-subtitle">Registrar resposta</h2>
                <form method="POST" action="{{ route('admin.privacy.update', $dataRequest) }}" class="mt-3 flex flex-col gap-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="f-resolution" class="adm-label">O que foi feito e respondido</label>
                        <textarea id="f-resolution" name="resolution" rows="7" maxlength="2000" required class="adm-input" placeholder="Ex.: Lead excluído em 10/12. Avisei pelo WhatsApp no mesmo dia.">{{ old('resolution') }}</textarea>
                        @error('resolution') <p class="adm-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" name="status" value="done" class="adm-btn">Atendido</button>
                        <button type="submit" name="status" value="rejected" class="adm-btn-ghost">Recusar (com motivo)</button>
                    </div>
                </form>
            @else
                <h2 class="adm-subtitle">Resposta</h2>
                <p class="mt-3 whitespace-pre-line text-sm text-white">{{ $dataRequest->resolution }}</p>
                <p class="adm-hint mt-3">{{ $dataRequest->status->label() }} em {{ $dataRequest->resolved_at?->format('d/m/Y H:i') }}{{ $dataRequest->resolver ? ' por '.$dataRequest->resolver->name : '' }}.</p>
            @endif
        </section>
    </div>
@endsection
