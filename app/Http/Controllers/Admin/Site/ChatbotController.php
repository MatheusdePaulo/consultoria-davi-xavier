<?php

namespace App\Http\Controllers\Admin\Site;

use App\Domain\Chatbot\Services\GeminiClient;
use App\Domain\Chatbot\Services\MiniXavier;
use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Models\Lead;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Site\UpdateChatbotRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Mini Xavier: liga/desliga a IA, o que ela sabe sobre a consultoria e um teste rápido.
 */
class ChatbotController extends Controller
{
    public function edit(Settings $settings, GeminiClient $gemini): View
    {
        Gate::authorize('manage-settings');

        return view('admin.chatbot.edit', [
            'enabled' => (bool) $settings->get('chatbot.enabled'),
            'knowledge' => (string) $settings->get('chatbot.knowledge'),
            'hasKey' => $gemini->isConfigured(),
            'model' => (string) config('services.gemini.model'),
            'leadsThisMonth' => Lead::query()->where('source', LeadSource::Chatbot)->where('created_at', '>=', now()->startOfMonth())->count(),
        ]);
    }

    public function update(UpdateChatbotRequest $request, Settings $settings, AuditLogger $audit): RedirectResponse
    {
        $changes = $settings->update($request->settings());

        if ($changes !== []) {
            $audit->record(AuditEvent::SettingsUpdated, properties: $changes);
        }

        return redirect()->route('admin.chatbot.edit')->with('status', $changes === [] ? 'Nada mudou.' : 'Chatbot atualizado.');
    }

    /**
     * Faz uma pergunta de teste com as regras atuais (não fica guardada).
     */
    public function test(Request $request, MiniXavier $miniXavier): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $question = $request->validate(['question' => ['required', 'string', 'max:300']])['question'];
        $reply = $miniXavier->answer($question);

        return redirect()->route('admin.chatbot.edit')
            ->withInput()
            ->with('testReply', $reply ?? 'Sem resposta da IA (desligada, sem chave, erro ou resposta barrada pelo compliance). No site, o chat usa o roteiro fixo.');
    }
}
