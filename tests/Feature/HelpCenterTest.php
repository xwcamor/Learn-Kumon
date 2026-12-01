<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelpCenterTest extends TestCase
{
    public function test_public_help_center_renders_the_main_guides_and_search(): void
    {
        $this->get(route('help'))
            ->assertOk()
            ->assertSee('Centro de ayuda')
            ->assertSee('id="helpSearch"', false)
            ->assertSee('id="examenes"', false)
            ->assertSee('id="multimedia"', false)
            ->assertSee('id="solucion"', false);
    }
}
