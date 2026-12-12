<?php

namespace App\Console\Commands;

use App\Domain\Core\Services\SiteSnapshot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Guarda o estado atual do site (banco + arquivos do painel) para poder voltar a ele com app:restore-snapshot.
 * Não sobrescreve uma cópia que já existe sem --force: assim a cópia da entrega não é trocada por engano.
 */
#[Signature('app:snapshot {--force : Substitui a cópia que já existe}')]
#[Description('Guarda uma cópia do site (banco e arquivos) para restaurar depois')]
class TakeSiteSnapshot extends Command
{
    public function handle(SiteSnapshot $snapshot): int
    {
        if ($snapshot->exists() && ! $this->option('force')) {
            $this->components->error("Já existe uma cópia de {$snapshot->takenAt()->format('d/m/Y H:i')}. Para trocar por uma nova, use --force.");

            return self::FAILURE;
        }

        $saved = $snapshot->save();

        $this->components->info("Cópia guardada: {$saved['tables']} tabelas, {$saved['rows']} registros e os arquivos do painel.");

        return self::SUCCESS;
    }
}
