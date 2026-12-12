<?php

namespace App\Http\Requests\Admin;

use App\Domain\Core\Support\MonthWeeks;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    /**
     * Palavras proibidas chegam do textarea (uma por linha ou separadas por vírgula).
     */
    protected function prepareForValidation(): void
    {
        $words = $this->input('compliance.forbidden_words');

        if (is_string($words)) {
            $list = preg_split('/[\r\n,]+/', $words) ?: [];
            $list = array_values(array_unique(array_filter(array_map(fn (string $word): string => mb_strtolower(trim($word)), $list))));

            $this->merge(['compliance' => [...$this->input('compliance', []), 'forbidden_words' => $list]]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'company.name' => ['required', 'string', 'max:120'],
            'company.owner_name' => ['required', 'string', 'max:120'],
            'company.domain' => ['nullable', 'string', 'max:120'],
            'company.whatsapp' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{10,20}$/'],
            'company.instagram' => ['nullable', 'string', 'max:60'],
            'company.email' => ['nullable', 'email', 'max:190'],
            'company.cnpj' => ['nullable', 'string', 'max:20'],
            'company.professional_registry' => ['nullable', 'string', 'max:60'],
            'company.pix_key' => ['nullable', 'string', 'max:120'],

            'compliance.results_disclaimer' => ['required', 'string', 'max:500'],
            'compliance.testimonials_disclaimer' => ['required', 'string', 'max:500'],
            'compliance.chatbot_disclaimer' => ['required', 'string', 'max:500'],
            'compliance.image_authorization_term' => ['sometimes', 'required', 'string', 'max:3000'],
            'compliance.forbidden_words' => ['array', 'max:100'],
            'compliance.forbidden_words.*' => ['string', 'max:60'],

            'students.renewal_notice_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:120'],

            'metrics.week_ranges' => ['required', 'string', 'max:60', function (string $attribute, mixed $value, Closure $fail): void {
                try {
                    MonthWeeks::fromSpec((string) $value);
                } catch (InvalidArgumentException $exception) {
                    $fail($exception->getMessage());
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company.name' => 'nome da empresa',
            'company.owner_name' => 'nome do responsável',
            'company.whatsapp' => 'WhatsApp',
            'company.email' => 'e-mail',
            'company.pix_key' => 'chave Pix',
            'compliance.results_disclaimer' => 'aviso de resultados',
            'compliance.testimonials_disclaimer' => 'aviso de depoimentos',
            'compliance.chatbot_disclaimer' => 'aviso do chatbot',
            'compliance.image_authorization_term' => 'termo de autorização de imagem',
            'students.renewal_notice_days' => 'aviso de renovação',
            'students.renewal_notice_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:120'],

            'metrics.week_ranges' => 'semanas do mês',
        ];
    }

    /**
     * Valores no formato do serviço de configurações ("grupo.campo" => valor).
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $settings = [];

        foreach ($this->validated() as $group => $fields) {
            foreach ($fields as $field => $value) {
                $settings["{$group}.{$field}"] = $value ?? '';
            }
        }

        if (isset($settings['students.renewal_notice_days'])) {
            $settings['students.renewal_notice_days'] = (int) $settings['students.renewal_notice_days'];
        }

        return $settings;
    }
}
