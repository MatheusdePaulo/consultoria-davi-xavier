<?php

namespace Tests\Feature\Marketing;

use App\Domain\Core\Services\Settings;
use App\Domain\Core\Support\ComplianceWords;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Models\Lead;
use App\Domain\Marketing\Enums\PostStatus;
use App\Domain\Marketing\Enums\ReviewStatus;
use App\Domain\Marketing\Models\MarketingPost;
use App\Domain\Marketing\Models\Review;
use App\Domain\Results\Models\Result;
use App\Domain\Results\Support\PrivatePhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            'author_name' => 'Ana S.', 'rating' => 5, 'messages' => [['from' => 'aluno', 'type' => 'text', 'text' => 'Mudou minha rotina.']], 'source' => 'whatsapp',
            'received_on' => now()->toDateString(), 'authorized' => '0',
        ])->assertRedirect(route('admin.reviews.index'));
        $review = Review::query()->firstOrFail();
        $this->assertSame(ReviewStatus::Pending, $review->status);

        // Sem autorização, nem o dono aprova; a assistente não aprova nunca.
        $this->actingAs($owner)->put(route('admin.reviews.status.update', $review), ['status' => 'approved'])->assertSessionHasErrors('status');
        $this->actingAs($assistant)->put(route('admin.reviews.update', $review), [
            ...$review->only(['author_name', 'rating', 'messages']), 'source' => 'whatsapp', 'received_on' => now()->toDateString(), 'authorized' => '1',
        ])->assertSessionHasNoErrors();
        $this->actingAs($assistant)->put(route('admin.reviews.status.update', $review), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($owner)->put(route('admin.reviews.status.update', $review), ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(1, Review::query()->publishable()->count());

        // Tirou a autorização: volta para revisão e sai do site.
        $this->actingAs($assistant)->put(route('admin.reviews.update', $review), [
            ...$review->only(['author_name', 'rating', 'messages']), 'source' => 'whatsapp', 'received_on' => now()->toDateString(), 'authorized' => '0',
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

    public function test_review_is_saved_as_a_conversation_with_a_private_photo_and_shown_on_the_site(): void
    {
        Storage::fake(Result::DISK);
        app(Settings::class)->update(['site.show_reviews' => true]);

        $this->actingAs(User::factory()->create())->post(route('admin.reviews.store'), [
            'author_name' => 'Ana S.', 'rating' => 5, 'source' => 'whatsapp', 'received_on' => now()->toDateString(), 'authorized' => '1',
            'messages' => [
                ['from' => 'aluno', 'type' => 'text', 'text' => 'Olha minha evolução!'],
                ['from' => 'davi', 'type' => 'text', 'text' => 'Que orgulho, Ana!'],
                ['from' => 'aluno', 'type' => 'photo', 'photo' => UploadedFile::fake()->image('evolucao.jpg', 1200, 1600)],
                ['from' => 'davi', 'type' => 'text', 'text' => 'Obrigado pelo feedback!'],
            ],
        ])->assertSessionHasNoErrors();

        $review = Review::query()->firstOrFail();
        $this->assertSame(['aluno', 'davi', 'aluno', 'davi'], array_column($review->messages, 'from'));
        $this->assertSame("Olha minha evolução!\nQue orgulho, Ana!\nObrigado pelo feedback!", $review->body);
        $photo = $review->photoAt(2);
        $this->assertStringStartsWith('reviews/', $photo);
        Storage::disk(Result::DISK)->assertExists($photo);

        // Antes de aprovar, a foto não abre no site; no painel abre.
        $this->get(route('site.reviews.photo', [$review, 2]))->assertNotFound();
        $this->get(route('admin.reviews.photo', [$review, 2]))->assertOk();
        $this->get(route('admin.reviews.edit', $review))->assertOk()->assertSee('Resposta do Davi')->assertSee('Que orgulho, Ana!');

        $review->forceFill(['status' => ReviewStatus::Approved])->save();

        $this->get(route('landing'))
            ->assertOk()
            ->assertSeeInOrder(['Olha minha evolução!', 'Que orgulho, Ana!', route('site.reviews.photo', [$review, 2]), 'Obrigado pelo feedback!'], false);
        $this->get(route('site.reviews.photo', [$review, 2]))->assertOk();
        $this->get(route('site.reviews.photo', [$review, 0]))->assertNotFound();   // mensagem de texto não é foto
    }

    public function test_photo_message_needs_a_new_photo_or_one_of_this_review(): void
    {
        Storage::fake(Result::DISK);
        $other = Review::factory()->create(['messages' => [['from' => 'aluno', 'type' => 'photo', 'photo' => 'reviews/de-outro.jpg']]]);
        $review = Review::factory()->create();

        $this->actingAs(User::factory()->create())->put(route('admin.reviews.update', $review), [
            'author_name' => 'Ana S.', 'rating' => 5, 'source' => 'whatsapp', 'received_on' => now()->toDateString(),
            'messages' => [['from' => 'aluno', 'type' => 'photo', 'keep' => $other->photoAt(0)]],
        ])->assertSessionHasErrors('messages.0.photo');
    }

    public function test_photos_removed_from_the_conversation_or_deleted_with_the_review_leave_the_disk(): void
    {
        Storage::fake(Result::DISK);
        $review = Review::factory()->create(['messages' => [
            ['from' => 'aluno', 'type' => 'photo', 'photo' => 'reviews/a.jpg'],
            ['from' => 'aluno', 'type' => 'photo', 'photo' => 'reviews/b.jpg'],
        ]]);
        Storage::disk(Result::DISK)->put('reviews/a.jpg', 'a');
        Storage::disk(Result::DISK)->put('reviews/b.jpg', 'b');
        Storage::disk(Result::DISK)->put(PrivatePhoto::siteVariantPath('reviews/a.jpg'), 'a');

        $this->actingAs(User::factory()->create())->put(route('admin.reviews.update', $review), [
            'author_name' => 'Ana S.', 'rating' => 5, 'source' => 'whatsapp', 'received_on' => now()->toDateString(),
            'messages' => [['from' => 'aluno', 'type' => 'photo', 'keep' => 'reviews/b.jpg']],
        ])->assertSessionHasNoErrors();

        Storage::disk(Result::DISK)->assertMissing(['reviews/a.jpg', PrivatePhoto::siteVariantPath('reviews/a.jpg')]);
        Storage::disk(Result::DISK)->assertExists('reviews/b.jpg');

        $this->actingAs(User::factory()->owner()->create())->delete(route('admin.reviews.destroy', $review));
        Storage::disk(Result::DISK)->assertMissing('reviews/b.jpg');
    }

    public function test_old_text_reviews_become_a_one_message_conversation(): void
    {
        $review = Review::factory()->create(['body' => 'Mudou minha rotina.']);

        $this->assertSame([['from' => 'aluno', 'type' => 'text', 'text' => 'Mudou minha rotina.']], $review->fresh()->messages);
    }
}
