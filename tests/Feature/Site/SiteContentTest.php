<?php

namespace Tests\Feature\Site;

use App\Domain\Core\Services\Settings;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Marketing\Models\Review;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_shows_only_approved_and_authorized_content_from_the_panel(): void
    {
        app(Settings::class)->update(['company.whatsapp' => '+5585999990000', 'site.show_reviews' => true]);
        $approved = Result::factory()->authorized()->create(['status' => ResultStatus::Approved, 'display_name' => 'Ana, 34']);
        Result::factory()->create(['status' => ResultStatus::Draft, 'display_name' => 'Rascunho Oculto']);
        Review::factory()->authorized()->create(['status' => ReviewStatus::Approved, 'body' => 'Depoimento publicado aqui.']);
        Review::factory()->create(['status' => ReviewStatus::Approved, 'body' => 'Sem autorização não aparece.']);

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('https://wa.me/5585999990000', false)
            ->assertSee('Ana, 34')
            ->assertSee(route('site.results.photo', [$approved, 'antes']), false)
            ->assertDontSee('Rascunho Oculto')
            ->assertSee('Depoimento publicado aqui.')
            ->assertDontSee('Sem autorização não aparece.')
            ->assertDontSee('Print real · aguardando autorização');
    }

    public function test_without_panel_content_the_landing_keeps_its_placeholders(): void
    {
        // Por padrão os depoimentos em texto não substituem os prints do carrossel.
        Review::factory()->authorized()->create(['status' => ReviewStatus::Approved, 'body' => 'Depoimento publicado aqui.']);
        $this->get(route('landing'))->assertOk()->assertSee('Print real · aguardando autorização')->assertDontSee('Depoimento publicado aqui.');
    }

    public function test_owner_can_hide_panel_content_from_the_site(): void
    {
        Review::factory()->authorized()->create(['status' => ReviewStatus::Approved, 'body' => 'Depoimento publicado aqui.']);

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.site.update'), ['show_results' => '1', 'show_reviews' => '0'])
            ->assertRedirect(route('admin.site.edit'));

        $this->get(route('landing'))->assertOk()->assertDontSee('Depoimento publicado aqui.');
    }

    public function test_public_photo_route_serves_only_approved_authorized_results(): void
    {
        Storage::fake(Result::DISK);
        $approved = Result::factory()->authorized()->create(['status' => ResultStatus::Approved]);
        $revoked = Result::factory()->create(['status' => ResultStatus::Archived]);
        Storage::disk(Result::DISK)->put($approved->after_path, 'jpeg');
        Storage::disk(Result::DISK)->put($revoked->after_path, 'jpeg');

        $this->get(route('site.results.photo', [$approved, 'depois']))->assertOk();
        $this->get(route('site.results.photo', [$revoked, 'depois']))->assertNotFound();
    }

    public function test_testimonials_show_the_number_of_reviews_and_the_average_rating(): void
    {
        app(Settings::class)->update(['site.show_reviews' => true]);
        Review::factory()->authorized()->create(['status' => ReviewStatus::Approved, 'rating' => 5]);
        Review::factory()->create(['rating' => 4]);                                         // pendente também conta
        Review::factory()->create(['rating' => 5]);
        Review::factory()->create(['rating' => 1, 'status' => ReviewStatus::Hidden]);       // oculta não conta

        $this->get(route('landing'))->assertOk()->assertSee('4,7')->assertSee('3 avaliações de alunos');

        app(Settings::class)->update(['site.show_reviews' => false]);
        $this->get(route('landing'))->assertOk()->assertDontSee('avaliações de alunos');
    }

    public function test_rating_badge_waits_for_at_least_three_reviews(): void
    {
        app(Settings::class)->update(['site.show_reviews' => true]);
        Review::factory()->count(2)->authorized()->create(['status' => ReviewStatus::Approved]);

        $this->get(route('landing'))->assertOk()->assertDontSee('avaliações de alunos');
    }
}
