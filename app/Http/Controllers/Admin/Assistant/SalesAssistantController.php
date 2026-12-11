<?php

namespace App\Http\Controllers\Admin\Assistant;

use App\Domain\Chatbot\Enums\AssistantMode;
use App\Domain\Chatbot\Services\SalesAssistant;
use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Students\Models\Student;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Assistant\SuggestReplyRequest;
use App\Http\Requests\Admin\Assistant\UpdateAssistantPromptsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Assistente de vendas: o Davi escolhe a situação, cola a conversa e recebe 3 sugestões de mensagem (Gemini).
 * Nada da conversa fica guardado. O dono ajusta os prompts na mesma página.
 */
class SalesAssistantController extends Controller
{
    public function show(Settings $settings, SalesAssistant $assistant): View
    {
        $prompts = ['base' => (string) $settings->get('assistant.base')];

        foreach (AssistantMode::cases() as $mode) {
            $prompts[$mode->value] = (string) $settings->get($mode->settingKey());
        }

        return view('admin.assistant.show', [
            'modes' => AssistantMode::cases(),
            'available' => $assistant->isAvailable(),
            'leads' => Lead::query()->whereNotIn('stage', [LeadStage::Won, LeadStage::Lost])->latest()->limit(300)->get(['id', 'name']),
            'students' => Student::query()->orderBy('name')->limit(500)->get(['id', 'name']),
            'prompts' => $prompts,
        ]);
    }

    public function suggest(SuggestReplyRequest $request, SalesAssistant $assistant): RedirectResponse
    {
        // A espera pelo Gemini pode passar do limite padrão do PHP na hospedagem (às vezes 30 s).
        if (function_exists('set_time_limit')) {
            set_time_limit(SalesAssistant::TIMEOUT + 15);
        }

        $lead = $request->lead();
        $student = $request->student();
        $suggestions = $assistant->suggest($request->mode(), (string) $request->validated('conversation'), $request->validated('note'), $lead, $student);

        if ($suggestions === null) {
            return back()->withInput()->with('assistantError', $assistant->isAvailable()
                ? 'A IA não respondeu agora. Tente de novo em alguns segundos.'
                : 'A IA está sem chave do Gemini. Coloque a GEMINI_API_KEY no .env do servidor.');
        }

        // O link do WhatsApp já abre a conversa com a pessoa escolhida e o texto preenchido.
        $target = $lead ?? $student;
        $suggestions = array_map(fn (array $suggestion): array => [
            ...$suggestion,
            'whatsapp' => $target?->whatsappUrl($suggestion['text']),
        ], $suggestions);

        return back()->withInput()->with('suggestions', $suggestions);
    }

    public function updatePrompts(UpdateAssistantPromptsRequest $request, Settings $settings, AuditLogger $audit): RedirectResponse
    {
        $changes = $settings->update($request->settings());

        if ($changes !== []) {
            $audit->record(AuditEvent::SettingsUpdated, properties: $changes);
        }

        return redirect()->route('admin.assistant.show')->with('status', $changes === [] ? 'Nada mudou.' : 'Prompts do assistente salvos.');
    }
}
