<?php

namespace App\Console\Commands;

use App\Domain\Results\Enums\AuthorizationStatus;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Students\Enums\StudentStatus;
use App\Domain\Students\Models\Student;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Leva para o painel os antes/depois que estavam fixos na landing (public/images):
 * cria um aluno fictício para cada foto ("Fulana 01"...) e o resultado já aprovado.
 * O Davi troca o nome do aluno depois, em Alunos. Pode rodar de novo: o que já existe é pulado.
 */
#[Signature('app:import-site-results')]
#[Description('Cria no painel os antes/depois que estavam fixos na landing')]
class ImportSiteResults extends Command
{
    /**
     * @var list<array{file: string, student: string, title: string, period: string}>
     */
    public const PHOTOS = [
        ['file' => 'fulana01.webp', 'student' => 'Fulana 01', 'title' => 'Redução de gordura e definição', 'period' => '5 meses'],
        ['file' => 'fulana02.webp', 'student' => 'Fulana 02', 'title' => 'Ganho de massa e definição', 'period' => '2 anos'],
        ['file' => 'fulano03.webp', 'student' => 'Fulano 03', 'title' => 'Emagrecimento e definição', 'period' => '9 meses'],
        ['file' => 'fulana04.jpg', 'student' => 'Fulana 04', 'title' => 'Redução de medidas e definição', 'period' => '3 meses'],
        ['file' => 'fulana05.png', 'student' => 'Fulana 05', 'title' => 'Definição corporal', 'period' => '3 meses'],
        ['file' => 'fulana06.jpg', 'student' => 'Fulana 06', 'title' => 'Redução de medidas e definição', 'period' => '11 meses'],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $created = 0;

        foreach (self::PHOTOS as $photo) {
            $path = 'results/site-'.$photo['file'];

            if (Result::query()->where('before_path', $path)->exists()) {
                $this->line("Já existe: {$photo['student']}");

                continue;
            }

            $source = $this->findPhoto($photo['file']);

            if ($source === null) {
                $this->warn("Foto não encontrada: images/{$photo['file']}");

                continue;
            }

            Storage::disk(Result::DISK)->put($path, (string) file_get_contents($source));

            $student = Student::query()->create([
                'name' => $photo['student'],
                'goal' => $photo['title'],
                'status' => StudentStatus::Active,
            ]);

            // Foto única (antes e depois na mesma imagem): os dois caminhos apontam para o mesmo arquivo.
            $result = new Result([
                'student_id' => $student->id,
                'display_name' => $photo['title'],
                'period_label' => $photo['period'],
                'before_path' => $path,
                'after_path' => $path,
            ]);
            $result->status = ResultStatus::Approved;
            $result->authorization = AuthorizationStatus::Granted;
            $result->authorized_at = now();
            $result->save();

            $created++;
            $this->info("Criado: {$photo['student']} · {$photo['title']} · {$photo['period']}");
        }

        $this->info("{$created} antes/depois criado(s).");

        return self::SUCCESS;
    }

    /**
     * No terminal da Hostinger o public_path() aponta para laravel/public, mas as imagens ficam em ../public_html.
     */
    private function findPhoto(string $file): ?string
    {
        foreach ([public_path('images/'.$file), dirname(base_path()).'/public_html/images/'.$file] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
