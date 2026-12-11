<?php

namespace App\Http\Controllers\Site;

use App\Domain\Privacy\Actions\ReceiveDataRequest;
use App\Domain\Privacy\Enums\DataRequestKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreDataRequestRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Página pública "Exclusão de dados (LGPD)": o titular pede para excluir, acessar ou corrigir os dados.
 */
class DataRequestController extends Controller
{
    public function create(): View
    {
        return view('pages.legal.data-request', ['kinds' => DataRequestKind::cases()]);
    }

    public function store(StoreDataRequestRequest $request, ReceiveDataRequest $receive): RedirectResponse
    {
        $dataRequest = $receive->handle($request->safe()->only(['kind', 'name', 'phone', 'email', 'details']), $request->ip());

        return redirect()->route('privacy.request')->with('protocol', [
            'number' => str_pad((string) $dataRequest->id, 5, '0', STR_PAD_LEFT),
            'due_on' => $dataRequest->due_on->format('d/m/Y'),
        ]);
    }
}
