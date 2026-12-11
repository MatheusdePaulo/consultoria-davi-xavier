<?php

namespace Tests\Feature\Marketing;

use App\Domain\Core\Support\ComplianceWords;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Models\Lead;
use App\Domain\Marketing\Enums\PostStatus;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Marketing\Models\MarketingPost;
use App\Domain\Marketing\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingAndReviewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_compliance_words_ignore_accents_and_case_but_not_parts_of_other_words(): void
    {
        $compliance = app(ComplianceWords::class);

        $this->assertSame(['emagreça'], $compliance->foundIn('EMAGRECA já com o método!'));
        $this->assertSame(['garantido'], $compliance->foundIn('Resultado Garantido.'));
        $this->assertSame(['treino'], $compliance->foundIn('Meus treinos da semana'));
        $this->assertSame([], $compliance->foundIn('Retreinou a postura'));
        $this->assertSame([], $compliance->foundIn(null));
    }

    public function test_posts_land_on_the_month_calendar_with_compliance_alerts(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.marketing.store'), [
            'title' => 'Resultado garantido em 30 dias',
            'channel' => 'reels',
            'status' => PostStatus::Producing->value,
            'scheduled_on' => '2026-05-31',   // último dia do mês também entra
        ])->assertRedirect(route('admin.marketing.index', ['mes' => '2026-05']));

        $post = MarketingPost::query()->firstOrFail();
        Lead::factory()->count(2)->create(['source' => LeadSource::Instagram, 'created_at' => '2026-05-03 10:00:00']);

        $this->actingAs($user)->get(route('admin.marketing.index', ['mes' => '2026-05']))
            ->assertOk()
            ->assertSee('Resultado garantido em 30 dias')
            ->assertSee('Palavra de alerta', false)
            ->assertSee('Leads do mês por origem');

        $this->actingAs($user)->get(route('admin.marketing.edit', $post))->assertOk()->assertSee('garantido');
        $this->actingAs($user)->get(route('admin.marketing.index', ['mes' => '2026-06']))->assertOk()->assertDontSee('Resultado garantido em 30 dias');
    }

    public function test_reviews_go_to_the_site_only_approved_and_authorized(): void
    {
        $owner = User::factory()->owner()->create();
        $assistant = User::factory()->create();

        $this->actingAs($assistant)->post(route('admin.reviews.store'), [
            'author_name' => 'Ana S.', 'rating' => 5, 'body' => 'Mudou minha rotina.', 'source' => 'whatsapp',
            'received_on' => now()->toDateString(), 'authorized' => '0',
        ])->assertRedirect(route('admin.reviews.index'));
        $review = Review::query()->firstOrFail();
        $this->assertSame(ReviewStatus::Pending, $review->status);

        // Sem autorização, nem o dono aprova; a assistente não aprova nunca.
        $this->actingAs($owner)->put(route('admin.reviews.status.update', $review), ['status' => 'approved'])->assertSessionHasErrors('status');
        $this->actingAs($assistant)->put(route('admin.reviews.update', $review), [
            ...$review->only(['author_name', 'rating', 'body']), 'source' => 'whatsapp', 'received_on' => now()->toDateString(), 'authorized' => '1',
        ])->assertSessionHasNoErrors();
        $this->actingAs($assistant)->put(route('admin.reviews.status.update', $review), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($owner)->put(route('admin.reviews.status.update', $review), ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(1, Review::query()->publishable()->count());

        // Tirou a autorização: volta para revisão e sai do site.
        $this->actingAs($assistant)->put(route('admin.reviews.update', $review), [
            ...$review->only(['author_name', 'rating', 'body']), 'source' => 'whatsapp', 'received_on' => now()->toDateString(), 'authorized' => '0',
        ]);
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
        $this->assertSame(0, Review::query()->publishable()->count());
    }

    public function test_reviews_page_summarizes_ratings(): void
    {
        Review::factory()->create(['rating' => 5]);
        Review::factory()->create(['rating' => 4]);
        Review::factory()->create(['rating' => 1, 'status' => ReviewStatus::Hidden]);

        $this->actingAs(User::factory()->create())->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee('4,5')
            ->assertSee('Para revisar');
    }
}
