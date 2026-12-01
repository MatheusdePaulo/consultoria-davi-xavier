<?php

namespace App\Console\Commands;

use App\Domain\Core\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Cria um usuário do painel pelo terminal (ex.: o primeiro acesso do Davi em produção).
 * Sem --password, gera uma senha forte e mostra UMA vez na tela.
 */
#[Signature('admin:create-user {email} {--name= : Nome exibido no painel} {--role=owner : owner ou assistant} {--password= : Senha (se omitida, é gerada)}')]
#[Description('Cria um usuário do painel administrativo')]
class CreateAdminUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $generated = $this->option('password') === null;
        $password = $this->option('password') ?? Str::password(16);

        $data = [
            'email' => $this->argument('email'),
            'name' => $this->option('name') ?: Str::before($this->argument('email'), '@'),
            'role' => $this->option('role'),
            'password' => $password,
        ];

        $validator = Validator::make($data, [
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create($validator->validated());

        $this->components->info("Usuário {$user->email} criado ({$user->role->label()}).");

        if ($generated) {
            $this->components->warn('Senha gerada (anote agora, ela não será mostrada de novo):');
            $this->line("  {$password}");
        }

        return self::SUCCESS;
    }
}
