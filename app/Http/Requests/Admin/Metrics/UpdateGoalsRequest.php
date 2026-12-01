<?php

namespace App\Http\Requests\Admin\Metrics;

use App\Domain\Core\Support\Money;
use App\Domain\Metrics\Enums\Metric;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class UpdateGoalsRequest extends FormRequest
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
        $rules = ['month' => ['required', 'date_format:Y-m']];

        foreach (Metric::cases() as $metric) {
            $rules["goals.{$metric->value}"] = $metric->isMoney()
                ? ['nullable', 'string', 'max:20']
                : ['nullable', 'integer', 'min:0', 'max:100000'];
        }

        return $rules;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach (Metric::cases() as $metric) {
                    $value = $this->input("goals.{$metric->value}");

                    if (! $metric->isMoney() || $value === null || $value === '') {
                        continue;
                    }

                    try {
                        Money::parse((string) $value);
                    } catch (InvalidArgumentException) {
                        $validator->errors()->add("goals.{$metric->value}", "Meta de {$metric->label()} inválida.");
                    }
                }
            },
        ];
    }

    /**
     * Metas já convertidas (dinheiro em centavos). Vazio = sem meta.
     *
     * @return array<string, int|null>
     */
    public function targets(): array
    {
        $targets = [];

        foreach (Metric::cases() as $metric) {
            $value = $this->input("goals.{$metric->value}");
            $targets[$metric->value] = $value === null || $value === ''
                ? null
                : ($metric->isMoney() ? Money::parse((string) $value) : (int) $value);
        }

        return $targets;
    }
}
