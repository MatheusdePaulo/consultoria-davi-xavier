<?php

namespace Tests\Feature\Admin;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Models\Lead;
use App\Domain\Students\Models\Student;
use App\Domain\Students\Models\StudentPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SiteSnapshotTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storage = sys_get_temp_dir().'/dx-snapshot-'.uniqid();
        File::ensureDirectoryExists("{$this->storage}/app/private/results");
        File::ensureDirectoryExists("{$this->storage}/app/public");
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);

        parent::tearDown();
    }

    public function test_restore_undoes_the_client_changes_but_keeps_new_chat_leads(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Davi']);
        $lead = Lead::factory()->create(['name' => 'Lead da entrega', 'source' => LeadSource::Instagram]);
        app(Settings::class)->update(['company.pix_key' => 'chave-da-entrega']);
        File::put("{$this->storage}/app/private/results/entrega.jpg", 'foto');

        $this->artisan('app:snapshot')->assertSuccessful();
        $this->artisan('app:snapshot')->assertFailed();   // não troca a cópia da entrega por engano

        // O cliente testa: apaga, cria, muda configurações e arquivos. E chega um lead real pelo chat.
        $this->travel(5)->minutes();
        $lead->delete();
        Lead::factory()->create(['name' => 'Lead de teste do cliente', 'source' => LeadSource::Instagram]);
        $owner->update(['name' => 'Nome trocado']);
        app(Settings::class)->update(['company.pix_key' => 'chave-de-teste']);
        File::delete("{$this->storage}/app/private/results/entrega.jpg");
        File::put("{$this->storage}/app/private/results/teste.jpg", 'foto');
        $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Pessoa real', 'phone' => '85988887777'])->assertOk();

        $this->artisan('app:restore-snapshot')
            ->expectsConfirmation('Voltar o site para a cópia de '.now()->subMinutes(5)->format('d/m/Y H:i').'? Tudo o que foi alterado depois será apagado.', 'yes')
            ->assertSuccessful();

        $this->assertSame(['Lead da entrega', 'Pessoa real'], Lead::query()->orderBy('id')->pluck('name')->all());
        $this->assertTrue(Lead::query()->where('name', 'Pessoa real')->firstOrFail()->events()->exists());
        $this->assertSame('Davi', $owner->fresh()->name);
        $this->assertSame('chave-da-entrega', app(Settings::class)->get('company.pix_key'));
        $this->assertFileExists("{$this->storage}/app/private/results/entrega.jpg");
        $this->assertFileDoesNotExist("{$this->storage}/app/private/results/teste.jpg");
    }

    public function test_restore_empties_tables_created_after_the_snapshot(): void
    {
        $this->artisan('app:snapshot')->assertSuccessful();

        // Cópia feita antes de existir a tabela de fotos dos alunos.
        $file = "{$this->storage}/app/snapshots/entrega/database.json";
        $snapshot = json_decode(File::get($file), true);
        unset($snapshot['tables']['student_photos']);
        File::put($file, json_encode($snapshot));

        StudentPhoto::factory()->create();

        $this->artisan('app:restore-snapshot', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, StudentPhoto::query()->count());
        $this->assertSame(0, Student::query()->count());
    }

    public function test_restore_asks_before_erasing_and_needs_a_snapshot(): void
    {
        $this->artisan('app:restore-snapshot')->assertFailed();

        $this->artisan('app:snapshot')->assertSuccessful();
        Lead::factory()->create();

        $this->artisan('app:restore-snapshot')->expectsConfirmation('Voltar o site para a cópia de '.now()->format('d/m/Y H:i').'? Tudo o que foi alterado depois será apagado.', 'no')->assertFailed();
        $this->assertSame(1, Lead::query()->count());
    }
}
