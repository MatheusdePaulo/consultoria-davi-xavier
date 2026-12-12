<?php

namespace App\Console\Commands;

use App\Domain\Core\Services\SiteSnapshot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Volta o site para a cópia guardada com app:snapshot: apaga tudo o que mudou depois dela.
 * Mantém os leads que chegaram pelo chat do site nesse meio-tempo. Todos saem do painel (sessões apagadas).
 */
#[Signature('app:restore-snapshot {--force : Não pede confirmação}')]
#[Description('Volta o site para a cópia guardada (apaga as alterações feitas depois dela)')]
class RestoreSiteSnapshot extends Command
{
    public function handle(SiteSnapshot $snapshot): int
    {
        if (! $snapshot->exists()) {
            $this->components->error('Não existe cópia guardada. Ela é criada com: php artisan app:snapshot');

            return self::FAILURE;
        }

        $takenAt = $snapshot->takenAt()->format('d/m/Y H:i');

        if (! $this->option('force') && ! $this->confirm("Voltar o site para a cópia de {$takenAt}? Tudo o que foi alterado depois será apagado.")) {
            $this->components->warn('Nada foi alterado.');

            return self::FAILURE;
        }

        $restored = $snapshot->restore();

        $this->components->info("Site restaurado para {$takenAt} ({$restored['rows']} registros).");

        if ($restored['kept_chat_leads'] > 0) {
            $this->components->info("Mantidos {$restored['kept_chat_leads']} leads novos do chat do site.");
        }

        return self::SUCCESS;
    }
}
