<?php

namespace App\Http\Requests\Chat;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Fim da triagem do /chat: nome, WhatsApp e respostas, só com consentimento.
 * "website" é um campo isca (honeypot): pessoas não preenchem, robôs sim.
 */
class ChatLeadRequest extends FormRequest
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
            'consent' => ['accepted'],
            'name' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ()-]{10,20}$/'],
            'goal' => ['nullable', 'string', 'max:60'],
            'format' => ['nullable', 'string', 'max:60'],
            'routine' => ['nullable', 'string', 'max:60'],
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['phone.regex' => 'Confere o número com DDD? Ex.: (85) 99999-0000.'];
    }
}
