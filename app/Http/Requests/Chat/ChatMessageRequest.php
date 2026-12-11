<?php

namespace App\Http\Requests\Chat;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pergunta livre do visitante para o Mini Xavier, com um pedaço curto da conversa.
 */
class ChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:300'],
            'history' => ['nullable', 'array', 'max:8'],
            'history.*.role' => ['required', 'in:user,model'],
            'history.*.text' => ['required', 'string', 'max:900'],
        ];
    }

    /**
     * @return list<array{role: 'user'|'model', text: string}>
     */
    public function history(): array
    {
        return array_values(array_map(
            fn (array $item): array => ['role' => $item['role'], 'text' => (string) $item['text']],
            $this->validated('history') ?? [],
        ));
    }
}
