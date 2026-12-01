<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_pages_render(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Davi Xavier']);
        $assistant = User::factory()->create();
        $this->actingAs($owner);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Olá, Davi!')->assertSee('Administração');
        $this->get(route('admin.users.index'))->assertOk()->assertSee($assistant->email);
        $this->get(route('admin.users.create'))->assertOk()->assertSee('Novo usuário');
        $this->get(route('admin.users.edit', $assistant))->assertOk()->assertSee('Pode acessar o painel');
        $this->get(route('admin.account.edit'))->assertOk()->assertSee('Trocar senha');
    }

    public function test_assistant_does_not_see_the_administration_menu(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Administração')
            ->assertDontSee(route('admin.settings.edit'));
    }
}
