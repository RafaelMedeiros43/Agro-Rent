<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    // A página inicial mostra as categorias, por isso precisa da base de dados
    use RefreshDatabase;

    public function test_home_page_renders_layout(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('AgroRent')
            ->assertSee('lang="pt"', false)
            ->assertSee('Ver catálogo')
            ->assertSee('images/logo.svg', false);
    }

    public function test_home_page_lists_categories_linking_to_catalog(): void
    {
        $category = Category::factory()->create(['type' => 'Tratores']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Tratores')
            ->assertSee(route('catalog.index', ['category_id' => $category->id]), false);
    }

    public function test_guest_sees_login_button(): void
    {
        $this->get('/')->assertOk()->assertSee('Entrar');
    }
}
