<?php

namespace App\Http\Requests\Admin\Privacy;

use App\Domain\Privacy\Enums\DataRequestStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveDataRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('handle-data-requests') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(DataRequestStatus::class)->only([DataRequestStatus::Done, DataRequestStatus::Rejected])],
            'resolution' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['resolution' => 'o que foi feito'];
    }
}
