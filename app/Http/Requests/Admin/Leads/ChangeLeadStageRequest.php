<?php

namespace App\Http\Requests\Admin\Leads;

use App\Domain\Leads\Enums\LeadStage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeLeadStageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('lead')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::enum(LeadStage::class)->only(LeadStage::quickTargets())],
            'occurred_on' => ['nullable', 'date', 'before_or_equal:today'],
            'call_on' => ['nullable', 'date', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['stage' => 'etapa', 'occurred_on' => 'data', 'call_on' => 'dia da call', 'note' => 'anotação'];
    }
}
