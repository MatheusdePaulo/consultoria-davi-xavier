<?php

namespace App\Http\Controllers\Admin\Students;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
use App\Domain\Students\Models\Student;
use App\Domain\Students\Models\StudentPhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Students\StoreStudentPhotosRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fotos de acompanhamento do aluno: as que ele manda ao longo do tempo. Disco privado, sem cache.
 */
class StudentPhotoController extends Controller
{
    public function store(StoreStudentPhotosRequest $request, Student $student, PrivatePhoto $photos, AuditLogger $audit): RedirectResponse
    {
        $files = $request->file('photos');

        foreach ($files as $file) {
            $student->photos()->create([
                // Mesma resolução dos antes/depois: a foto pode virar um deles e ainda receber zoom na montagem.
                'path' => $photos->store($file, StudentPhoto::FOLDER, PrivatePhoto::RESULT_MAX_SIDE),
                'taken_on' => $request->validated('taken_on'),
                'note' => $request->validated('note'),
                'created_by' => $request->user()->id,
            ]);
        }

        $audit->record(AuditEvent::StudentPhotosAdded, $student, ['count' => count($files)]);

        return redirect()->to(route('admin.students.show', $student).'#fotos')
            ->with('status', count($files) === 1 ? 'Foto adicionada.' : count($files).' fotos adicionadas.');
    }

    public function destroy(Student $student, StudentPhoto $photo, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('update', $student);

        $audit->record(AuditEvent::StudentPhotoDeleted, $student, ['taken_on' => $photo->taken_on->toDateString()]);
        $photo->delete();

        return redirect()->to(route('admin.students.show', $student).'#fotos')->with('status', 'Foto excluída.');
    }

    public function file(Student $student, StudentPhoto $photo): StreamedResponse
    {
        Gate::authorize('view', $student);

        abort_unless(Storage::disk(Result::DISK)->exists($photo->path), 404);

        return Storage::disk(Result::DISK)->response($photo->path, headers: [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Disposition' => 'inline',
        ]);
    }
}
