<?php

namespace Tests\Feature\Metrics;

use App\Domain\Metrics\Models\DailyEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_saves_a_day_and_editing_it_again_updates_the_same_row(): void
    {
        $owner = User::factory()->owner()->create();
        $date = now()->subDay()->toDateString();

        $this->actingAs($owner)->put(route('admin.daily-entries.update', $date), ['welcomes' => 5, 'responses' => 2, 'cash_revenue' => '1.850,00'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->put(route('admin.daily-entries.update', $date), ['welcomes' => 6, 'responses' => 2, 'cash_revenue' => '1.850,00'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('daily_entries', 1);
        $entry = DailyEntry::query()->firstOrFail();
        $this->assertSame(6, $entry->welcomes);
        $this->assertSame(185000, $entry->cash_revenue_cents);
    }

    public function test_assistant_cannot_change_cash_revenue(): void
    {
        $date = now()->toDateString();
        DailyEntry::create(['date' => $date, 'cash_revenue_cents' => 50000]);

        $this->actingAs(User::factory()->create())
            ->put(route('admin.daily-entries.update', $date), ['welcomes' => 3, 'responses' => 1, 'cash_revenue' => '999.999,00'])
            ->assertSessionHasNoErrors();

        $entry = DailyEntry::query()->firstOrFail();
        $this->assertSame(3, $entry->welcomes);
        $this->assertSame(50000, $entry->cash_revenue_cents);
    }

    public function test_future_days_are_rejected(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.daily-entries.update', now()->addDay()->toDateString()), ['welcomes' => 1, 'responses' => 0])
            ->assertStatus(422);
    }

    public function test_page_warns_about_days_without_entries(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.daily-entries.edit'))
            ->assertOk()
            ->assertSee('Sem lançamento nos últimos dias')
            ->assertSee(now()->subDay()->format('d/m'));
    }
}
