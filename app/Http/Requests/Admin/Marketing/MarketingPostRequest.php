<?php

namespace App\Http\Requests\Admin\Marketing;

use App\Domain\Marketing\Enums\PostChannel;
use App\Domain\Marketing\Enums\PostStatus;
use App\Domain\Marketing\Models\MarketingPost;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarketingPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post instanceof MarketingPost
            ? ($this->user()?->can('update', $post) ?? false)
            : ($this->user()?->can('create', MarketingPost::class) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'channel' => ['required', Rule::enum(PostChannel::class)],
            'status' => ['required', Rule::enum(PostStatus::class)],
            'scheduled_on' => ['required', 'date'],
            'caption' => ['nullable', 'string', 'max:2200'],
            'link' => ['nullable', 'url:https', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['title' => 'tema', 'channel' => 'canal', 'status' => 'situação', 'scheduled_on' => 'data', 'caption' => 'legenda', 'link' => 'link'];
    }
}
