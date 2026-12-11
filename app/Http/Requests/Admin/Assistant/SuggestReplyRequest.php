<?php

namespace App\Http\Requests\Admin\Assistant;

use App\Domain\Chatbot\Enums\AssistantMode;
use App\Domain\Leads\Models\Lead;
use App\Domain\Students\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pedido de sugestões ao Assistente de vendas. Lead ou aluno é opcional e só entra se a pessoa logada pode vê-lo.
 */
class SuggestReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $lead = $this->lead();
        $student = $this->student();

        return ($lead === null || $user->can('view', $lead)) && ($student === null || $user->can('view', $student));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::enum(AssistantMode::class)],
            'conversation' => ['required', 'string', 'max:3000'],
            'note' => ['nullable', 'string', 'max:500'],
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['mode' => 'situação', 'conversation' => 'conversa', 'note' => 'observação', 'lead_id' => 'lead', 'student_id' => 'aluno'];
    }

    public function mode(): AssistantMode
    {
        return AssistantMode::from((string) $this->validated('mode'));
    }

    /**
     * O lead só vale nas situações de lead (e o aluno só nas de aluno).
     */
    public function lead(): ?Lead
    {
        $mode = AssistantMode::tryFrom((string) $this->input('mode'));

        return $mode && ! $mode->isForStudent() && $this->integer('lead_id') > 0 ? Lead::query()->find($this->integer('lead_id')) : null;
    }

    public function student(): ?Student
    {
        $mode = AssistantMode::tryFrom((string) $this->input('mode'));

        return $mode?->isForStudent() && $this->integer('student_id') > 0 ? Student::query()->find($this->integer('student_id')) : null;
    }
}
