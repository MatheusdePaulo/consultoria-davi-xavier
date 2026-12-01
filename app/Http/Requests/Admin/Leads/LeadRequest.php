<?php

namespace App\Http\Requests\Admin\Leads;

use App\Domain\Leads\Enums\LeadPotential;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cadastro e edição do lead. Na criação dá para já escolher a etapa inicial (ex.: boas-vindas enviadas).
 */
class LeadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $lead = $this->route('lead');

        return $lead instanceof Lead
            ? ($this->user()?->can('update', $lead) ?? false)
            : ($this->user()?->can('create', Lead::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $creating = ! $this->route('lead') instanceof Lead;

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{8,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'instagram' => ['nullable', 'string', 'max:60'],
            'source' => ['required', Rule::enum(LeadSource::class)],
            'potential' => ['nullable', Rule::enum(LeadPotential::class)],
            'next_step' => ['nullable', 'string', 'max:190'],
            'objection' => ['nullable', 'string', 'max:190'],
            'next_followup_at' => ['nullable', 'date'],
            'owner_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'notes' => ['nullable', 'string', 'max:2000'],
            'lost_reason' => ['nullable', 'string', 'max:190'],
            'stage' => [Rule::excludeIf(! $creating), 'nullable', Rule::enum(LeadStage::class)->only([LeadStage::New, ...LeadStage::quickTargets()])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome', 'phone' => 'telefone', 'source' => 'origem', 'potential' => 'potencial',
            'next_step' => 'próximo passo', 'objection' => 'objeção', 'next_followup_at' => 'próximo follow-up',
            'owner_user_id' => 'responsável', 'notes' => 'observações', 'lost_reason' => 'motivo da perda', 'stage' => 'etapa',
        ];
    }
}
