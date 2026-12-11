<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Dados de exemplo só fora de produção.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Produção: nenhum dado de exemplo foi criado. Use php artisan admin:create-user.');

            return;
        }

        $this->call([
            DemoUsersSeeder::class,
            DemoFunnelSeeder::class,
            DemoStudentsSeeder::class,
        ]);
    }
}
