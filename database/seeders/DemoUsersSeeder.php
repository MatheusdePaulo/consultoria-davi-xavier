<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Usuários de EXEMPLO para navegar no painel localmente. Nunca roda em produção
 * (em produção, crie o acesso com: php artisan admin:create-user email@dominio --name="Davi Xavier").
 */
class DemoUsersSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Demo@DXavier2026';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::factory()->owner()->create([
            'name' => 'Davi Xavier (exemplo)',
            'email' => 'davi@exemplo.test',
            'password' => self::DEMO_PASSWORD,
        ]);

        User::factory()->create([
            'name' => 'Assistente (exemplo)',
            'email' => 'assistente@exemplo.test',
            'password' => self::DEMO_PASSWORD,
        ]);

        $this->command?->info('Painel: davi@exemplo.test / assistente@exemplo.test — senha '.self::DEMO_PASSWORD);
    }
}
