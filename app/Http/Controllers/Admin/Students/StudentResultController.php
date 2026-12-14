<?php

namespace App\Http\Controllers\Admin\Students;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\ResultComposer;
use App\Domain\Students\Models\Student;
use App\Domain\Students\Models\StudentPhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Students\StudentResultRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Antes/depois a partir das fotos de acompanhamento: o Davi escolhe qual é o antes e qual é o depois.
 * O resultado recebe cópias das fotos (excluir o resultado não apaga as fotos do aluno, e vice-versa).
 */
class StudentResultController extends Controller
{
    public function store(StudentResultRequest $request, Student $student, ResultComposer $composer, AuditLogger $audit): RedirectResponse
    {
        $before = $student->photos()->findOrFail($request->integer('before_photo_id'));
        $after = $student->photos()->findOrFail($request->integer('after_photo_id'));

        $result = Result::query()->create([
            'student_id' => $student->id,
            'display_name' => $student->name,
            'period_label' => $this->periodLabel($before, $after),
            'before_path' => $this->copy($before),
            'after_path' => $this->copy($after),
            'created_by' => $request->user()->id,
        ]);

        $audit->record(AuditEvent::ResultCreated, $result, ['student_id' => $student->id, 'from_photos' => [$before->id, $after->id]]);

        try {
            $composer->initialize($result);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('admin.results.show', $result)
                ->with('status', 'Antes/depois criado, mas não consegui montar a imagem padronizada. Tente "Enquadramento" de novo.');
        }

        return redirect()->route('admin.results.framing.edit', $result)
            ->with('status', 'Antes/depois criado como rascunho. Confira o enquadramento e salve. O nome e a legenda do site você ajusta em "Editar".');
    }

    private function copy(StudentPhoto $photo): string
    {
        $path = 'results/'.Str::random(40).'.jpg';
        Storage::disk(Result::DISK)->copy($photo->path, $path);

        return $path;
    }

    /**
     * "16 semanas" a partir das datas das duas fotos (vazio se forem do mesmo dia ou fora de ordem).
     */
    private function periodLabel(StudentPhoto $before, StudentPhoto $after): ?string
    {
        $weeks = (int) $before->taken_on->diffInWeeks($after->taken_on, false);

        return $weeks >= 1 ? $weeks.' '.($weeks === 1 ? 'semana' : 'semanas') : null;
    }
}
