<?php

namespace App\Http\Requests\Chat;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Respostas da triagem do /chat, enviadas depois que o lead já foi criado com o WhatsApp.
 * Chega por um link assinado (devolvido por /chat/lead), então só quem criou o lead consegue enviar.
 */
class ChatAnswersRequest extends FormRequest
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
            'goal' => ['nullable', 'string', 'max:60'],
            'format' => ['nullable', 'string', 'max:60'],
            'routine' => ['nullable', 'string', 'max:60'],
        ];
    }
}
