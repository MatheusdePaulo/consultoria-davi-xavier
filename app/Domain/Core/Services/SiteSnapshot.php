<?php

namespace App\Domain\Core\Services;

use App\Domain\Leads\Enums\LeadSource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Cópia do site inteiro (banco + arquivos enviados pelo painel) para voltar a um ponto conhecido.
 * Uso: guardar o estado da entrega antes do cliente testar e, se precisar, desfazer o que ele mudou.
 *
 * O banco vai num JSON (funciona igual em MySQL e SQLite); os arquivos são copiados de storage/app/private e public.
 * Ao restaurar, os leads que chegaram pelo chat do site depois da cópia são mantidos (são pessoas reais, com consentimento).
 */
class SiteSnapshot
{
    /**
     * Tabelas que não entram na cópia: estrutura, cache e filas. A de sessões é esvaziada ao restaurar (todos saem do painel).
     *
     * @var list<string>
     */
    private const SKIPPED_TABLES = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    /**
     * @var list<string>
     */
    private const FILE_FOLDERS = ['private', 'public'];

    public function __construct(private string $name = 'entrega') {}

    public function directory(): string
    {
        return storage_path("app/snapshots/{$this->name}");
    }

    public function exists(): bool
    {
        return File::exists($this->databaseFile());
    }

    public function takenAt(): ?CarbonImmutable
    {
        return $this->exists() ? CarbonImmutable::parse($this->read()['taken_at']) : null;
    }

    /**
     * @return array{tables: int, rows: int}
     */
    public function save(): array
    {
        $tables = [];

        foreach ($this->tables() as $table) {
            $tables[$table] = DB::table($table)->get()->map(fn (object $row): array => (array) $row)->all();
        }

        File::deleteDirectory($this->directory());
        File::ensureDirectoryExists($this->directory());
        File::put($this->databaseFile(), json_encode(['taken_at' => now()->toIso8601String(), 'tables' => $tables], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        foreach (self::FILE_FOLDERS as $folder) {
            if (File::isDirectory(storage_path("app/{$folder}"))) {
                File::copyDirectory(storage_path("app/{$folder}"), "{$this->directory()}/files/{$folder}");
            }
        }

        return ['tables' => count($tables), 'rows' => array_sum(array_map('count', $tables))];
    }

    /**
     * @return array{rows: int, kept_chat_leads: int}
     */
    public function restore(): array
    {
        if (! $this->exists()) {
            throw new RuntimeException("Não existe cópia \"{$this->name}\". Rode primeiro: php artisan app:snapshot");
        }

        $snapshot = $this->read();
        $chatLeads = $this->chatLeadsSince(CarbonImmutable::parse($snapshot['taken_at']));
        $rows = 0;

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($snapshot, $chatLeads, &$rows): void {
                $current = $this->tables();

                // Tabela criada depois da cópia (ex.: fotos dos alunos) estava vazia naquela hora: esvazia também.
                foreach ($current as $table) {
                    DB::table($table)->delete();
                }

                foreach ($snapshot['tables'] as $table => $records) {
                    if (! in_array($table, $current, true)) {
                        continue;
                    }

                    $columns = array_flip(Schema::getColumnListing($table));

                    foreach (array_chunk($records, 200) as $chunk) {
                        DB::table($table)->insert(array_map(fn (array $record): array => array_intersect_key($record, $columns), $chunk));
                    }

                    $rows += count($records);
                }

                $this->reinsertChatLeads($chatLeads);

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->delete();
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        foreach (self::FILE_FOLDERS as $folder) {
            $target = storage_path("app/{$folder}");
            File::ensureDirectoryExists($target);
            File::cleanDirectory($target);

            if (File::isDirectory("{$this->directory()}/files/{$folder}")) {
                File::copyDirectory("{$this->directory()}/files/{$folder}", $target);
            }
        }

        Cache::flush();

        return ['rows' => $rows, 'kept_chat_leads' => $chatLeads->count()];
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        return array_values(array_filter(
            Schema::getTableListing(schemaQualified: false),
            fn (string $table): bool => ! in_array($table, self::SKIPPED_TABLES, true) && ! str_starts_with($table, 'sqlite_'),
        ));
    }

    /**
     * Leads novos do chat do site (com a linha do tempo), para não sumirem no reset.
     *
     * @return Collection<int, array{lead: array<string, mixed>, events: list<array<string, mixed>>}>
     */
    private function chatLeadsSince(CarbonImmutable $takenAt): Collection
    {
        return DB::table('leads')
            ->where('source', LeadSource::Chatbot->value)
            ->where('created_at', '>', $takenAt)
            ->get()
            ->map(fn (object $lead): array => [
                'lead' => (array) $lead,
                'events' => DB::table('lead_events')->where('lead_id', $lead->id)->get()->map(fn (object $event): array => (array) $event)->all(),
            ]);
    }

    /**
     * @param  Collection<int, array{lead: array<string, mixed>, events: list<array<string, mixed>>}>  $chatLeads
     */
    private function reinsertChatLeads(Collection $chatLeads): void
    {
        foreach ($chatLeads as $chatLead) {
            $lead = array_diff_key($chatLead['lead'], ['id' => true, 'owner_user_id' => true]);

            if (DB::table('leads')->where('phone', $lead['phone'])->exists()) {
                continue;
            }

            $leadId = DB::table('leads')->insertGetId($lead);

            foreach ($chatLead['events'] as $event) {
                DB::table('lead_events')->insert(array_merge(array_diff_key($event, ['id' => true]), ['lead_id' => $leadId, 'user_id' => null]));
            }
        }
    }

    /**
     * @return array{taken_at: string, tables: array<string, list<array<string, mixed>>>}
     */
    private function read(): array
    {
        return json_decode(File::get($this->databaseFile()), true, flags: JSON_THROW_ON_ERROR);
    }

    private function databaseFile(): string
    {
        return "{$this->directory()}/database.json";
    }
}
