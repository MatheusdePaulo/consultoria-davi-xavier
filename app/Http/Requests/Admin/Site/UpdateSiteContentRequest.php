<?php

namespace App\Http\Requests\Admin\Site;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteContentRequest extends FormRequest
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
            'show_results' => ['boolean'],
            'show_reviews' => ['boolean'],
        ];
    }

    /**
     * @return array{'site.show_results': bool, 'site.show_reviews': bool}
     */
    public function settings(): array
    {
        return ['site.show_results' => $this->boolean('show_results'), 'site.show_reviews' => $this->boolean('show_reviews')];
    }
}
