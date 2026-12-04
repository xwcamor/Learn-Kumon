<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_student_registration_goes_to_dashboard_not_a_restricted_intended_url(): void
    {
        $this->withSession([
            'url.intended' => route('rooms.create'),
        ])->post(route('register'), [
            'name' => 'Estudiante de prueba',
            'email' => 'nuevo.estudiante@example.test',
            'password' => 'PasswordSeguro123!',
            'password_confirmation' => 'PasswordSeguro123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'nuevo.estudiante@example.test',
            'role' => 'student',
        ]);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('rooms.create'))->assertForbidden();
    }
}
