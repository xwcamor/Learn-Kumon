<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelpManualTest extends TestCase
{
    public function test_manual_is_publicly_accessible_and_describes_the_main_workflow(): void
    {
        $this->get(route('help'))
            ->assertOk()
            ->assertSee('Aprende a sacarle el máximo a')
            ->assertSee('Crear y organizar un cuestionario')
            ->assertSee('Crear preguntas con ayuda de IA')
            ->assertSee('Crear una sala e invitar participantes')
            ->assertSee('¿Cómo se calculan los puntos?');
    }
}
