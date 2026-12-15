<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_registration_validates_input_instead_of_crashing()
    {
        User::factory()->create(['email' => 'ada@example.com', 'role' => 'magang']);

        $this->post('/register', ['name' => '', 'email' => 'ada@example.com', 'password' => '123'])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->get('/register')->assertSee('alert-danger', false);
    }

    public function test_registered_user_is_always_magang()
    {
        $this->post('/register', [
            'name' => 'Peserta',
            'email' => 'peserta@example.com',
            'password' => 'password-kuat',
            'role' => 'admin',
        ]);

        $this->assertSame('magang', User::where('email', 'peserta@example.com')->value('role'));
    }
}
