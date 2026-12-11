<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

/**
 * Gera o .zip para publicar na hospedagem compartilhada da Hostinger (sem SSH, sem Node no servidor).
 *
 * O zip tem duas pastas, para extrair dentro de domains/<domínio>/:
 *   laravel/      o projeto (com vendor/ de produção), FORA da pasta pública;
 *   public_html/  só o conteúdo de public/ (index.php aponta para ../laravel).
 * Não leva .env, banco, testes, node_modules nem as fotos/termos de storage/.
 */
#[Signature('app:deploy-package {--skip-build : Não roda npm run build (usa o public/build que já existe)}')]
#[Description('Gera o .zip de publicação para a Hostinger (laravel/ + public_html/)')]
class DeployPackage extends Command
{
    /**
     * Pastas/arquivos do projeto que não vão para o servidor.
     *
     * @var list<string>
     */
    private const EXCLUDED_PREFIXES = ['tests/', '.github/', '.ai/', 'docs/', 'node_modules/', 'public/hot', 'phpunit.xml', '.env'];

    public function handle(): int
    {
        $root = storage_path('app/deploy');
        $stage = $root.'/stage';

        if (! $this->option('skip-build')) {
            $this->components->task('npm run build', fn () => $this->runProcess(['npm', 'run', 'build'], base_path()));
        }

        if (! File::exists(public_path('build/manifest.json'))) {
            $this->components->error('Falta public/build. Rode "npm run build" e tente de novo.');

            return self::FAILURE;
        }

        File::deleteDirectory($stage);

        $this->components->task('Copiando o projeto', fn () => $this->copyProject($stage.'/laravel'));
        $this->components->task('composer install (produção)', fn () => $this->runProcess(
            ['composer', 'install', '--no-dev', '--optimize-autoloader', '--no-interaction', '--no-progress'],
            $stage.'/laravel',
        ));
        $this->components->task('Montando public_html', fn () => $this->buildPublicHtml($stage));

        $zipPath = $root.'/davixavier-'.now()->format('Y-m-d-His').'.zip';
        $this->components->task('Compactando', fn () => $this->zip($stage, $zipPath));
        File::deleteDirectory($stage);

        $this->newLine();
        $this->components->info('Pacote pronto: '.$zipPath);
        $this->line('  Envie para domains/<seu domínio>/ no Gerenciador de Arquivos, extraia e siga docs/DEPLOY-HOSTINGER.md.');
        $this->line('  O zip NÃO tem .env nem storage/app/private: o que já está no servidor é mantido.');

        return self::SUCCESS;
    }

    private function copyProject(string $target): bool
    {
        $files = $this->runProcess(['git', 'ls-files', '-co', '--exclude-standard', '-z'], base_path());

        foreach (array_filter(explode("\0", $files)) as $file) {
            if ($this->isExcluded($file) || ! is_file(base_path($file))) {
                continue;
            }

            File::ensureDirectoryExists(dirname($target.'/'.$file));
            File::copy(base_path($file), $target.'/'.$file);
        }

        File::copyDirectory(public_path('build'), $target.'/public/build');

        return true;
    }

    private function isExcluded(string $file): bool
    {
        // Em storage/ só vão os .gitignore (a estrutura das pastas); nunca fotos, termos, logs ou sessões.
        if (str_starts_with($file, 'storage/')) {
            return basename($file) !== '.gitignore';
        }

        if (str_starts_with($file, 'database/') && str_contains($file, '.sqlite')) {
            return true;
        }

        foreach (self::EXCLUDED_PREFIXES as $prefix) {
            if (str_starts_with($file, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function buildPublicHtml(string $stage): bool
    {
        File::moveDirectory($stage.'/laravel/public', $stage.'/public_html');

        $index = File::get($stage.'/public_html/index.php');
        $index = str_replace("__DIR__.'/../", "__DIR__.'/../laravel/", $index);
        $index = str_replace(
            '$app->handleRequest(Request::capture());',
            "// A pasta pública é public_html (não laravel/public).\n\$app->usePublicPath(__DIR__);\n\n\$app->handleRequest(Request::capture());",
            $index,
        );

        if (substr_count($index, '/../laravel/') !== 3 || ! str_contains($index, 'usePublicPath')) {
            throw new RuntimeException('public/index.php mudou: confira o DeployPackage antes de publicar.');
        }

        File::put($stage.'/public_html/index.php', $index);

        // Força https antes das regras do Laravel.
        $htaccess = File::get($stage.'/public_html/.htaccess');
        $https = "    # Sempre https\n    RewriteCond %{HTTPS} !=on\n    RewriteCond %{HTTP:X-Forwarded-Proto} !https\n    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]\n\n";
        File::put($stage.'/public_html/.htaccess', str_replace("    RewriteEngine On\n\n", "    RewriteEngine On\n\n".$https, $htaccess));

        // Fora do public_html, nada é acessível pela web; mesmo assim, bloqueia o acesso direto se alguém apontar o domínio errado.
        File::put($stage.'/laravel/.htaccess', "Require all denied\n");

        return true;
    }

    private function zip(string $stage, string $zipPath): bool
    {
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Não foi possível criar {$zipPath}");
        }

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file->isFile()) {
                $zip->addFile($file->getPathname(), ltrim(substr($file->getPathname(), strlen($stage)), '/'));
            }
        }

        return $zip->close();
    }

    /**
     * @param  list<string>  $command
     */
    private function runProcess(array $command, string $path): string
    {
        $result = Process::path($path)->timeout(600)->run($command);

        if ($result->failed()) {
            throw new RuntimeException(implode(' ', $command)." falhou:\n".$result->errorOutput());
        }

        return $result->output();
    }
}
