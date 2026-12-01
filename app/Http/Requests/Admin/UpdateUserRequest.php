<?php

namespace App\Http\Requests\Admin;

use App\Domain\Core\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('user')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * O painel nunca pode ficar sem um dono ativo — inclusive o próprio Davi não se rebaixa nem se desativa.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['role', 'is_active'])) {
                    return;
                }

                /** @var User $target */
                $target = $this->route('user');
                $staysActiveOwner = $this->enum('role', UserRole::class) === UserRole::Owner && $this->boolean('is_active');

                if (! $target->isOwner() || ! $target->is_active || $staysActiveOwner) {
                    return;
                }

                if ($target->is($this->user())) {
                    $validator->errors()->add('role', 'Você não pode tirar o seu próprio acesso de dono nem se desativar.');

                    return;
                }

                $otherActiveOwners = User::query()
                    ->where('role', UserRole::Owner)
                    ->where('is_active', true)
                    ->whereKeyNot($target->getKey())
                    ->exists();

                if (! $otherActiveOwners) {
                    $validator->errors()->add('role', 'O painel precisa de pelo menos um dono ativo.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nome', 'role' => 'perfil', 'is_active' => 'situação', 'password' => 'senha'];
    }
}
