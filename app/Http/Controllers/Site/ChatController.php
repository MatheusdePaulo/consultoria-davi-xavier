<?php

namespace App\Http\Controllers\Site;

use App\Domain\Chatbot\Actions\CaptureChatLead;
use App\Domain\Chatbot\Services\MiniXavier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ChatLeadRequest;
use App\Http\Requests\Chat\ChatMessageRequest;
use Illuminate\Http\JsonResponse;

/**
 * Back-end do /chat. As mensagens NÃO são guardadas (LGPD): vão para a IA e voltam.
 */
class ChatController extends Controller
{
    /**
     * Recebe o que a pessoa digita no chat (os botões de dúvida são respondidos pelo roteiro fixo no navegador).
     * Sem IA (sem chave, desligada, erro ou resposta barrada pelo compliance): {"reply": null}
     * e o navegador sugere chamar o Davi no WhatsApp.
     */
    public function message(ChatMessageRequest $request, MiniXavier $miniXavier): JsonResponse
    {
        return response()->json([
            'reply' => $miniXavier->answer($request->validated('message'), $request->history()),
        ]);
    }

    public function lead(ChatLeadRequest $request, CaptureChatLead $captureLead): JsonResponse
    {
        $captureLead->handle($request->safe()->only(['name', 'phone', 'goal', 'format', 'routine']), $request->ip());

        return response()->json(['ok' => true]);
    }
}
