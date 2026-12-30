<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomepageTest extends TestCase
{
    public function test_homepage_has_a_link_to_the_demo_panel(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Decisões claras para cada etapa do contrato.')
            ->assertSee('/admin/login');
    }
}
