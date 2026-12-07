<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_home_page_renders_layout(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('AgroRent')
            ->assertSee('lang="pt"', false)
            ->assertSee('Ver catálogo');
    }
}
