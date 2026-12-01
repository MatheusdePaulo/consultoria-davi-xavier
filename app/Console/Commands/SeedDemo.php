<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Recria os dados de EXEMPLO do painel. Bloqueado em produção.
 */
#[Signature('app:seed-demo {--fresh : Apaga o banco inteiro antes (migrate:fresh)}')]
#[Description('Cria (ou recria) os dados de exemplo do painel — só fora de produção')]
class SeedDemo extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->components->error('Bloqueado em produção: este comando apaga e inventa dados.');

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            $this->call('migrate:fresh', ['--force' => true]);
        }

        $this->call('db:seed', ['--force' => true]);

        return self::SUCCESS;
    }
}
