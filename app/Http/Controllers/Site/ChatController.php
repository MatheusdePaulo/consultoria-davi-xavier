<?php

namespace App\Http\Controllers\Site;

use App\Domain\Chatbot\Actions\CaptureChatLead;
use App\Domain\Chatbot\Services\MiniXavier;
use App\Domain\Leads\Models\Lead;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\ChatAnswersRequest;
use App\Http\Requests\Chat\ChatLeadRequest;
use App\Http\Requests\Chat\ChatMessageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\URL;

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

    /**
     * Cria o lead assim que a pessoa deixa o WhatsApp (logo depois do nome).
     * Devolve um link assinado para o navegador mandar as respostas da triagem quando ela terminar.
     */
    public function lead(ChatLeadRequest $request, CaptureChatLead $captureLead): JsonResponse
    {
        $lead = $captureLead->handle($request->safe()->only(['name', 'phone', 'goal', 'format', 'routine']), $request->ip());

        return response()->json([
            'ok' => true,
            'answers_url' => URL::temporarySignedRoute(
                'chatbot.lead.answers',
                now()->addHours(2),
                ['lead' => $lead, 'novo' => $lead->wasRecentlyCreated ? 1 : 0],
                absolute: false,
            ),
        ]);
    }

    public function answers(ChatAnswersRequest $request, Lead $lead, CaptureChatLead $captureLead): JsonResponse
    {
        $captureLead->recordAnswers($lead, $request->safe()->only(['goal', 'format', 'routine']), $request->query('novo') === '1');

        return response()->json(['ok' => true]);
    }
}
