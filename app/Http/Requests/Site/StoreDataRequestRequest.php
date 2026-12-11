<?php

namespace App\Http\Requests\Site;

use App\Domain\Privacy\Enums\DataRequestKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Formulário público "Exclusão de dados". Precisa de WhatsApp ou e-mail para localizar a pessoa e responder.
 */
class StoreDataRequestRequest extends FormRequest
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
            'kind' => ['required', Rule::enum(DataRequestKind::class)],
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'required_without:email', 'string', 'regex:/^\+?[0-9 ()-]{10,20}$/'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:120'],
            'details' => ['nullable', 'string', 'max:1000'],
            'confirm' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kind' => 'pedido',
            'name' => 'nome',
            'phone' => 'WhatsApp',
            'email' => 'e-mail',
            'details' => 'detalhes',
            'confirm' => 'confirmação',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required_without' => 'Informe o WhatsApp ou o e-mail que você usou com a consultoria.',
            'email.required_without' => 'Informe o WhatsApp ou o e-mail que você usou com a consultoria.',
            'phone.regex' => 'Confira o WhatsApp: use o número com DDD.',
            'confirm.accepted' => 'Confirme que os dados são seus.',
        ];
    }
}
