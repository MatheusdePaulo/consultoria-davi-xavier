<?php

namespace App\Console\Commands;

use App\Domain\Chatbot\Services\GeminiClient;
use App\Domain\Core\Enums\UserRole;
use App\Domain\Core\Services\Settings;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Roda no servidor depois de cada envio: migrations, cache de produção e uma checagem do que falta.
 * Sem SSH (Hostinger básica), dá para rodar por um Cron Job temporário: o resultado fica em storage/logs/after-deploy.log.
 */
#[Signature('app:after-deploy {--check : Só confere, sem migrations nem cache}')]
#[Description('Depois de publicar: migrations, cache de produção e checagem da configuração')]
class AfterDeploy extends Command
{
    /** @var list<string> */
    private array $report = [];

    public function handle(Settings $settings, GeminiClient $gemini): int
    {
        $this->remember('== '.now()->format('d/m/Y H:i:s').' ==');

        try {
            DB::connection()->getPdo();
        } catch (Throwable $exception) {
            $this->problem('Banco de dados: sem conexão ('.$exception->getMessage().'). Confira DB_* no .env.');

            return $this->finish(self::FAILURE);
        }

        if (! $this->option('check')) {
            $this->call('migrate', ['--force' => true]);
            $this->call('optimize:clear');
            $this->call('optimize');
            $this->ok('Migrations e cache de produção atualizados.');
        }

        $this->checkEnvironment();

        File::isWritable(storage_path('framework')) && File::isWritable(storage_path('app/private'))
            ? $this->ok('Pasta storage com permissão de escrita.')
            : $this->problem('Sem permissão de escrita em storage/ (ajuste para 755 no Gerenciador de Arquivos).');

        extension_loaded('gd')
            ? $this->ok('Extensão GD ativa (fotos de antes/depois).')
            : $this->problem('Extensão GD desligada: ative em hPanel > PHP > Extensões.');

        User::query()->where('role', UserRole::Owner)->where('is_active', true)->exists()
            ? $this->ok('Existe um dono ativo no painel.')
            : $this->problem('Nenhum dono no painel: crie com "php artisan admin:create-user email --role=owner --password=..."');

        filled($settings->get('company.whatsapp'))
            ? $this->ok('WhatsApp configurado.')
            : $this->problem('WhatsApp vazio: Painel > Configurações (os botões do site não funcionam sem ele).');

        $gemini->isConfigured()
            ? $this->ok('Chave do Gemini configurada.')
            : $this->warning('Sem GEMINI_API_KEY: o chat responde só com o roteiro fixo.');

        filled($settings->get('company.email'))
            ? $this->ok('E-mail de contato configurado (aparece na política de privacidade).')
            : $this->warning('Sem e-mail em Configurações: a política de privacidade mostra só o WhatsApp e o formulário.');

        return $this->finish(collect($this->report)->contains(fn (string $line): bool => str_starts_with($line, '✗')) ? self::FAILURE : self::SUCCESS);
    }

    private function checkEnvironment(): void
    {
        app()->isProduction() ? $this->ok('APP_ENV=production.') : $this->problem('APP_ENV não é production.');
        config('app.debug') ? $this->problem('APP_DEBUG=true: mostra erros e segredos aos visitantes. Use false.') : $this->ok('APP_DEBUG=false.');
        filled(config('app.key')) ? $this->ok('APP_KEY definida.') : $this->problem('APP_KEY vazia.');
        str_starts_with((string) config('app.url'), 'https://') ? $this->ok('APP_URL com https.') : $this->problem('APP_URL deve começar com https://');
        config('session.secure') ? $this->ok('Cookie de sessão só por https.') : $this->warning('SESSION_SECURE_COOKIE=true recomendado.');
    }

    private function ok(string $message): void
    {
        $this->remember('✓ '.$message);
        $this->components->info($message);
    }

    private function warning(string $message): void
    {
        $this->remember('! '.$message);
        $this->components->warn($message);
    }

    private function problem(string $message): void
    {
        $this->remember('✗ '.$message);
        $this->components->error($message);
    }

    private function remember(string $line): void
    {
        $this->report[] = $line;
    }

    private function finish(int $code): int
    {
        File::append(storage_path('logs/after-deploy.log'), implode(PHP_EOL, $this->report).PHP_EOL.PHP_EOL);

        return $code;
    }
}
