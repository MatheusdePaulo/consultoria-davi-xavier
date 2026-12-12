<?php

namespace App\Http\Requests\Admin\Metrics;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTemplatesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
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
            'automation.welcome_template' => ['required', 'string', 'max:600'],
            'automation.fup_template_1' => ['required', 'string', 'max:600'],
            'automation.fup_template_2' => ['required', 'string', 'max:600'],
            'automation.fup_template_3' => ['required', 'string', 'max:600'],
            'automation.renewal_template' => ['sometimes', 'required', 'string', 'max:600'],
            'automation.payment_reminder_template' => ['sometimes', 'required', 'string', 'max:600'],
            'automation.pix_charge_template' => ['sometimes', 'required', 'string', 'max:600'],
            'automation.review_request_template' => ['sometimes', 'required', 'string', 'max:600'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'automation.welcome_template' => 'mensagem de boas-vindas',
            'automation.fup_template_1' => 'FUP 1',
            'automation.fup_template_2' => 'FUP 2',
            'automation.fup_template_3' => 'FUP 3',
            'automation.renewal_template' => 'renovação',
            'automation.payment_reminder_template' => 'lembrete de parcela',
            'automation.pix_charge_template' => 'cobrança no Pix',
            'automation.review_request_template' => 'pedido de avaliação',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function settings(): array
    {
        $settings = [];

        foreach ($this->validated('automation') as $field => $value) {
            $settings["automation.{$field}"] = $value;
        }

        return $settings;
    }
}
