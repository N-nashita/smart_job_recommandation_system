<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/candidate/register');

        $response->assertStatus(200)
            ->assertDontSee('name="category"', false)
            ->assertDontSee('name="degree"', false)
            ->assertDontSee('name="experience"', false);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/candidate/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('candidate.dashboard', absolute: false));
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'category' => null,
            'experience' => null,
            'degree' => null,
        ]);

        $this->post('/logout');

        $this->post('/candidate/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
    }
}
