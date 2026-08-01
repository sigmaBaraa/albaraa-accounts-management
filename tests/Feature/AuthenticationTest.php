<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_pages_redirect_guests(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_first_user_setup_is_available_only_once(): void
    {
        $this->get(route('setup.show'))->assertOk();

        $this->post(route('setup.store'), [
            'username' => 'albaraa',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['username' => 'albaraa']);

        $this->get(route('setup.show'))->assertNotFound();

        $this->post(route('setup.store'), [
            'username' => 'second',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_remember_and_logout_work(): void
    {
        User::factory()->create([
            'username' => 'owner',
            'password' => Hash::make('password123'),
        ]);

        $this->post(route('login.store'), [
            'username' => 'owner',
            'password' => 'password123',
            'remember' => '1',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        User::factory()->create([
            'username' => 'owner',
            'password' => Hash::make('password123'),
        ]);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), [
                'username' => 'owner',
                'password' => 'bad-password',
            ]);
        }

        $this->post(route('login.store'), [
            'username' => 'owner',
            'password' => 'bad-password',
        ])->assertSessionHasErrors('username');
    }
}
