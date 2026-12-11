<?php

namespace App\Http\Requests\Admin\Site;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateChatbotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['boolean'],
            'knowledge' => ['required', 'string', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['knowledge' => 'o que a IA sabe'];
    }

    /**
     * @return array{'chatbot.enabled': bool, 'chatbot.knowledge': string}
     */
    public function settings(): array
    {
        return ['chatbot.enabled' => $this->boolean('enabled'), 'chatbot.knowledge' => (string) $this->validated('knowledge')];
    }
}
