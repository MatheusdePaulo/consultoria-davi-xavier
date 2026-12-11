<?php

namespace Tests\Feature\Results;

use App\Domain\Results\Enums\AuthorizationStatus;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResultGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(Result::DISK);
    }

    public function test_photos_are_stored_privately_resized_and_without_metadata(): void
    {
        $student = Student::factory()->create(['name' => 'Ana Lima']);

        $response = $this->actingAs(User::factory()->create())->post(route('admin.results.store'), [
            'student_id' => $student->id,
            'display_name' => 'Ana, 34',
            'period_label' => '16 semanas',
            'before_photo' => UploadedFile::fake()->image('antes.jpg', 3000, 4000),
            'after_photo' => UploadedFile::fake()->image('depois.png', 800, 1000),
        ]);

        $result = Result::query()->firstOrFail();
        $response->assertRedirect(route('admin.results.framing.edit', $result));   // confere o enquadramento automático
        $this->assertSame(ResultStatus::Draft, $result->status);
        $this->assertSame(AuthorizationStatus::Pending, $result->authorization);

        Storage::disk(Result::DISK)->assertExists([$result->before_path, $result->after_path]);
        $this->assertStringStartsWith('results/', $result->before_path);
        $this->assertStringEndsWith('.jpg', $result->after_path);

        [$width, $height] = getimagesizefromstring(Storage::disk(Result::DISK)->get($result->before_path));
        $this->assertSame([1800, 2400], [$width, $height]);   // lado maior limitado a 2400 px (sobra para o zoom da montagem)
        $this->assertStringNotContainsString('Exif', Storage::disk(Result::DISK)->get($result->before_path));
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring(Storage::disk(Result::DISK)->get($result->after_path))[2]);   // PNG regravado em JPEG
    }

    public function test_photos_open_only_inside_the_panel_and_are_not_cached(): void
    {
        $result = Result::factory()->create();
        Storage::disk(Result::DISK)->put($result->before_path, 'jpeg');

        $this->get(route('admin.results.file', [$result, 'antes']))->assertRedirect(route('admin.login'));

        $response = $this->actingAs(User::factory()->create())->get(route('admin.results.file', [$result, 'antes']))->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $this->actingAs(User::factory()->create())->get(route('admin.results.file', [$result, 'termo']))->assertNotFound();
    }

    public function test_approval_needs_the_signed_term_and_the_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $assistant = User::factory()->create();
        $result = Result::factory()->create();

        $this->actingAs($owner)->put(route('admin.results.status.update', $result), ['status' => 'approved'])->assertSessionHasErrors('status');
        $this->assertSame(ResultStatus::Draft, $result->fresh()->status);

        $this->actingAs($assistant)->post(route('admin.results.authorization.store', $result), [
            'term_file' => UploadedFile::fake()->create('termo.pdf', 200, 'application/pdf'),
            'confirm' => '1',
        ])->assertSessionHasNoErrors();

        $result->refresh();
        $this->assertTrue($result->isAuthorized());
        Storage::disk(Result::DISK)->assertExists($result->authorization_path);

        $this->actingAs($assistant)->put(route('admin.results.status.update', $result), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($owner)->put(route('admin.results.status.update', $result), ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(ResultStatus::Approved, $result->fresh()->status);
    }

    public function test_revoking_the_authorization_takes_the_result_off_the_site(): void
    {
        $result = Result::factory()->authorized()->create(['status' => ResultStatus::Approved]);

        $this->actingAs(User::factory()->create())->delete(route('admin.results.authorization.destroy', $result))->assertSessionHasNoErrors();

        $result->refresh();
        $this->assertSame(AuthorizationStatus::Revoked, $result->authorization);
        $this->assertSame(ResultStatus::Archived, $result->status);
        $this->assertNotNull($result->revoked_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'result.revoked', 'subject_id' => $result->id]);
    }

    public function test_only_the_owner_deletes_and_files_leave_the_disk(): void
    {
        $result = Result::factory()->authorized()->create();
        Storage::disk(Result::DISK)->put($result->before_path, 'a');
        Storage::disk(Result::DISK)->put($result->after_path, 'b');
        Storage::disk(Result::DISK)->put($result->authorization_path, 'c');

        $this->actingAs(User::factory()->create())->delete(route('admin.results.destroy', $result))->assertForbidden();
        $this->actingAs(User::factory()->owner()->create())->delete(route('admin.results.destroy', $result))->assertRedirect(route('admin.results.index'));

        $this->assertModelMissing($result);
        Storage::disk(Result::DISK)->assertMissing([$result->before_path, $result->after_path, $result->authorization_path]);
    }

    public function test_the_site_gets_a_light_copy_of_the_photo_that_leaves_the_disk_with_the_result(): void
    {
        $result = Result::factory()->authorized()->create(['status' => ResultStatus::Approved]);
        $photo = UploadedFile::fake()->image('antes.jpg', 1472, 1069);
        Storage::disk(Result::DISK)->put($result->before_path, (string) file_get_contents($photo->getRealPath()));
        $variant = PrivatePhoto::siteVariantPath($result->before_path);

        $response = $this->get(route('site.results.photo', [$result, 'antes']))->assertOk();

        [$width, $height] = getimagesizefromstring($response->streamedContent());
        $this->assertSame([900, 654], [$width, $height]);   // lado maior limitado a 900 px
        Storage::disk(Result::DISK)->assertExists([$result->before_path, $variant]);

        $this->actingAs(User::factory()->owner()->create())->delete(route('admin.results.destroy', $result));

        Storage::disk(Result::DISK)->assertMissing([$result->before_path, $variant]);
    }

    public function test_the_printable_term_uses_the_text_from_settings(): void
    {
        $result = Result::factory()->create(['student_id' => Student::factory()->create(['name' => 'Ana Lima'])->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.results.term', $result))
            ->assertOk()
            ->assertSee('Eu, Ana Lima, autorizo')
            ->assertSee('Assinatura de Ana Lima');
    }
}
