<?php

namespace Tests\Feature\Students;

use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Students\Actions\DeleteStudent;
use App\Domain\Students\Models\Student;
use App\Domain\Students\Models\StudentPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentPhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Result::DISK);
    }

    public function test_several_progress_photos_are_stored_privately_with_their_date(): void
    {
        $student = Student::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('admin.students.photos.store', $student), [
            'photos' => [UploadedFile::fake()->image('mes1.jpg', 3000, 4000), UploadedFile::fake()->image('mes2.png', 600, 800)],
            'taken_on' => '2026-11-10',
            'note' => 'Fim do 1º mês',
        ])->assertRedirect(route('admin.students.show', $student).'#fotos');

        $photos = $student->photos()->get();
        $this->assertCount(2, $photos);
        $this->assertSame('2026-11-10', $photos[0]->taken_on->toDateString());
        $this->assertSame('Fim do 1º mês', $photos[1]->note);
        Storage::disk(Result::DISK)->assertExists($photos->pluck('path')->all());
        $this->assertStringStartsWith(StudentPhoto::FOLDER.'/', $photos[0]->path);
        [$width, $height] = getimagesizefromstring(Storage::disk(Result::DISK)->get($photos[0]->path));
        $this->assertSame([1800, 2400], [$width, $height]);   // mesma resolução dos antes/depois
    }

    public function test_photo_date_cannot_be_in_the_future(): void
    {
        $student = Student::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('admin.students.photos.store', $student), [
            'photos' => [UploadedFile::fake()->image('mes1.jpg')],
            'taken_on' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors('taken_on');
    }

    public function test_photo_opens_only_inside_the_panel_and_only_under_its_own_student(): void
    {
        $photo = StudentPhoto::factory()->create();
        Storage::disk(Result::DISK)->put($photo->path, 'jpeg');

        $this->get(route('admin.students.photos.file', [$photo->student, $photo]))->assertRedirect(route('admin.login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.students.photos.file', [$photo->student, $photo]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($user)->get(route('admin.students.photos.file', [Student::factory()->create(), $photo]))->assertNotFound();
    }

    public function test_choosing_two_photos_creates_a_draft_before_and_after_with_copies(): void
    {
        $student = Student::factory()->create(['name' => 'Fulano 01']);
        $photos = collect(['2026-08-01', '2026-09-01', '2026-10-01', '2026-11-01'])->map(function (string $day) use ($student): StudentPhoto {
            $photo = StudentPhoto::factory()->for($student)->create(['taken_on' => $day]);
            Storage::disk(Result::DISK)->put($photo->path, UploadedFile::fake()->image('foto.jpg', 600, 800)->getContent());

            return $photo;
        });

        $response = $this->actingAs(User::factory()->create())->post(route('admin.students.results.store', $student), [
            'before_photo_id' => $photos[0]->id,
            'after_photo_id' => $photos[3]->id,
        ]);

        $result = Result::query()->firstOrFail();
        $response->assertRedirect(route('admin.results.framing.edit', $result));
        $this->assertSame($student->id, $result->student_id);
        $this->assertSame('Fulano 01', $result->display_name);
        $this->assertSame('13 semanas', $result->period_label);
        $this->assertSame(ResultStatus::Draft, $result->status);
        $this->assertSame(Storage::disk(Result::DISK)->get($photos[0]->path), Storage::disk(Result::DISK)->get($result->before_path));
        $this->assertSame(Storage::disk(Result::DISK)->get($photos[3]->path), Storage::disk(Result::DISK)->get($result->after_path));
        $this->assertNotSame($photos[0]->path, $result->before_path);

        $result->delete();   // excluir o antes/depois não apaga as fotos do aluno
        Storage::disk(Result::DISK)->assertExists([$photos[0]->path, $photos[3]->path]);
    }

    public function test_before_and_after_must_be_different_photos_of_the_same_student(): void
    {
        $student = Student::factory()->create();
        $photo = StudentPhoto::factory()->for($student)->create();
        $otherStudentsPhoto = StudentPhoto::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.students.results.store', $student), ['before_photo_id' => $photo->id, 'after_photo_id' => $photo->id])
            ->assertSessionHasErrors('after_photo_id');
        $this->actingAs($user)->post(route('admin.students.results.store', $student), ['before_photo_id' => $photo->id, 'after_photo_id' => $otherStudentsPhoto->id])
            ->assertSessionHasErrors('after_photo_id');
        $this->assertSame(0, Result::query()->count());
    }

    public function test_deleting_a_photo_or_the_student_removes_the_files(): void
    {
        $student = Student::factory()->create();
        [$first, $second] = StudentPhoto::factory()->for($student)->count(2)->create();
        Storage::disk(Result::DISK)->put($first->path, 'jpeg');
        Storage::disk(Result::DISK)->put($second->path, 'jpeg');

        $this->actingAs(User::factory()->create())->delete(route('admin.students.photos.destroy', [$student, $first]))->assertRedirect();
        $this->assertModelMissing($first);
        Storage::disk(Result::DISK)->assertMissing($first->path);

        app(DeleteStudent::class)->handle($student);
        $this->assertModelMissing($second);
        Storage::disk(Result::DISK)->assertMissing($second->path);
    }

    public function test_student_page_lists_the_photos_to_choose_before_and_after(): void
    {
        $student = Student::factory()->create();
        StudentPhoto::factory()->for($student)->create(['taken_on' => '2026-10-05']);

        $this->actingAs(User::factory()->create())->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee('Fotos de acompanhamento')
            ->assertSee('05/10/2026')
            ->assertSee('Criar antes/depois');
    }
}
