<?php

namespace App\Http\Requests\Admin\Assistant;

use App\Domain\Chatbot\Enums\AssistantMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Prompts do Assistente de vendas (só o dono): o "base" e o objetivo de cada situação.
 */
class UpdateAssistantPromptsRequest extends FormRequest
{
    /** Tamanho máximo de cada prompt (instruções gerais e cada situação). */
    public const MAX_LENGTH = 10000;

    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = ['prompts.base' => ['required', 'string', 'max:'.self::MAX_LENGTH]];

        foreach (AssistantMode::cases() as $mode) {
            $rules["prompts.{$mode->value}"] = ['required', 'string', 'max:'.self::MAX_LENGTH];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = ['prompts.base' => 'instruções gerais'];

        foreach (AssistantMode::cases() as $mode) {
            $attributes["prompts.{$mode->value}"] = $mode->label();
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function settings(): array
    {
        return collect($this->validated('prompts'))
            ->mapWithKeys(fn (string $prompt, string $key): array => ["assistant.{$key}" => trim(str_replace("\r\n", "\n", $prompt))])
            ->all();
    }
}
