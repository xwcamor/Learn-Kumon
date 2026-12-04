<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_registration_goes_to_dashboard_and_cannot_create_rooms(): void
    {
        $this->withSession([
            'url.intended' => route('rooms.create'),
        ])->post(route('register'), [
            'name' => 'Estudiante de prueba',
            'email' => 'nuevo.estudiante@example.test',
            'role' => 'student',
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

    public function test_teacher_can_register_directly_without_manual_approval(): void
    {
        $this->post(route('register'), [
            'name' => 'Docente de prueba',
            'email' => 'nuevo.docente@example.test',
            'role' => 'teacher',
            'password' => 'PasswordSeguro123!',
            'password_confirmation' => 'PasswordSeguro123!',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'nuevo.docente@example.test',
            'role' => 'teacher',
        ]);

        $this->get(route('rooms.create'))->assertOk();
    }

    public function test_registration_requires_a_valid_public_role_and_never_allows_admin(): void
    {
        $base = [
            'name' => 'Cuenta inválida',
            'email' => 'cuenta.invalida@example.test',
            'password' => 'PasswordSeguro123!',
            'password_confirmation' => 'PasswordSeguro123!',
        ];

        $this->from(route('register'))
            ->post(route('register'), $base)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('role');

        $this->from(route('register'))
            ->post(route('register'), $base + ['role' => 'admin'])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', [
            'email' => 'cuenta.invalida@example.test',
        ]);
        $this->assertGuest();
    }
}
