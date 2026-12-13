<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Machine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    // A página inicial mostra categorias, números e máquinas, por isso precisa da base de dados
    use RefreshDatabase;

    public function test_home_page_renders_layout(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('AgroRent')
            ->assertSee('lang="pt"', false)
            ->assertSee('Ver máquinas')
            ->assertSee('images/logo.svg', false)
            ->assertSee('id="como-funciona"', false);
    }

    public function test_guest_sees_register_and_login_buttons(): void
    {
        $this->get('/')->assertOk()->assertSee('Registar')->assertSee('Entrar');
    }

    public function test_navbar_has_machines_and_accessories_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('catalog.index', ['group' => 'maquinas']), false)
            ->assertSee(route('catalog.index', ['group' => 'acessorios']), false);
    }

    public function test_home_page_splits_categories_into_machines_and_accessories(): void
    {
        $tratores = Category::factory()->create(['type' => 'Tratores']);
        $reboques = Category::factory()->accessory()->create(['type' => 'Reboques']);
        Machine::factory()->count(2)->for(EquipmentModel::factory()->for($tratores))->create();

        $response = $this->get('/')->assertOk();

        $this->assertTrue($response->viewData('machineCategories')->contains($tratores));
        $this->assertTrue($response->viewData('accessoryCategories')->contains($reboques));
        $this->assertSame(2, $response->viewData('machineCategories')->first()->machines_count);
        // Sem o "false": o & do URL aparece como &amp; no HTML
        $response->assertSee(route('catalog.index', ['group' => 'acessorios', 'category_id' => $reboques->id]));
    }

    public function test_home_page_shows_featured_machines_and_stats(): void
    {
        $machine = Machine::factory()->create(['daily_price' => 45]);

        $this->get('/')
            ->assertOk()
            ->assertSee($machine->display_name)
            ->assertSee('45,00 €');
    }
}
