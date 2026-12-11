<?php

namespace Tests\Feature\Site;

use App\Console\Commands\ImportSiteResults;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportSiteResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_photos_become_approved_results_of_fictional_students_once(): void
    {
        Storage::fake(Result::DISK);

        $this->artisan('app:import-site-results')->assertSuccessful();
        $this->artisan('app:import-site-results')->assertSuccessful();

        $this->assertSame(count(ImportSiteResults::PHOTOS), Result::query()->count());
        $first = Result::query()->with('student')->orderBy('id')->first();
        $this->assertSame('Fulana 01', $first->student->name);
        $this->assertSame('5 meses', $first->period_label);
        $this->assertTrue($first->isOnSite());
        $this->assertTrue($first->isSinglePhoto());
        Storage::disk(Result::DISK)->assertExists($first->before_path);

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Redução de gordura e definição')
            ->assertSee(route('site.results.photo', [$first, 'antes']), false)
            ->assertDontSee(route('site.results.photo', [$first, 'depois']), false);
        $this->get(route('site.results.photo', [$first, 'antes']))->assertOk();
    }

    public function test_renaming_the_student_keeps_the_result_linked(): void
    {
        Storage::fake(Result::DISK);
        $this->artisan('app:import-site-results')->assertSuccessful();

        $student = Student::query()->where('name', 'Fulano 03')->firstOrFail();
        $student->update(['name' => 'João Silva']);

        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee('Emagrecimento e definição')
            ->assertSee('Mostrar no site');
    }

    public function test_owner_takes_a_result_off_the_site_from_the_panel(): void
    {
        $result = Result::factory()->authorized()->create(['status' => ResultStatus::Approved, 'display_name' => 'Lucas (exemplo)']);
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get(route('admin.results.show', $result))->assertOk()->assertSee('Tirar do site');
        $this->get(route('landing'))->assertSee('Lucas (exemplo)');

        $this->actingAs($owner)
            ->put(route('admin.results.status.update', $result), ['status' => ResultStatus::Draft->value])
            ->assertRedirect(route('admin.results.show', $result));

        $this->get(route('landing'))->assertOk()->assertDontSee('Lucas (exemplo)');
        $this->get(route('site.results.photo', [$result, 'antes']))->assertNotFound();
    }

    public function test_student_page_shows_the_photo_and_toggles_it_on_the_site(): void
    {
        Storage::fake(Result::DISK);
        $this->artisan('app:import-site-results')->assertSuccessful();
        $student = Student::query()->where('name', 'Fulana 02')->firstOrFail();
        $result = $student->results()->firstOrFail();
        $owner = User::factory()->owner()->create();
        $studentPage = route('admin.students.show', $student);

        $this->actingAs($owner)->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee(route('admin.results.file', [$result, 'antes']), false);
        $this->get($studentPage)
            ->assertOk()
            ->assertSee(route('admin.results.file', [$result, 'antes']), false)
            ->assertSee('Mostrar no site');

        $this->from($studentPage)
            ->put(route('admin.results.status.update', $result), ['status' => ResultStatus::Draft->value, 'from_student' => '1'])
            ->assertRedirect($studentPage);
        $this->get(route('landing'))->assertDontSee(route('site.results.photo', [$result, 'antes']), false);

        $this->from($studentPage)
            ->put(route('admin.results.status.update', $result), ['status' => ResultStatus::Approved->value, 'from_student' => '1'])
            ->assertRedirect($studentPage);
        $this->get(route('landing'))->assertSee(route('site.results.photo', [$result, 'antes']), false);
    }

    public function test_photos_are_found_in_public_html_when_running_from_the_hostinger_terminal(): void
    {
        Storage::fake(Result::DISK);
        $root = sys_get_temp_dir().'/dx-deploy-'.uniqid();
        mkdir($root.'/laravel', 0777, true);
        mkdir($root.'/public_html/images', 0777, true);
        copy(public_path('images/fulana01.webp'), $root.'/public_html/images/fulana01.webp');

        $this->app->setBasePath($root.'/laravel');
        $this->app->usePublicPath($root.'/laravel/public');

        $this->artisan('app:import-site-results')->assertSuccessful();

        $this->assertSame(1, Result::query()->count());
        $this->assertSame('Fulana 01', Student::query()->value('name'));
    }
}
