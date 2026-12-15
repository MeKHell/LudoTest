<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_with_a_single_use_token()
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $member = User::factory()->create();
        $invite = $member->registrationTokens()->create(['token' => 'one-time-token']);

        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'registration_token' => 'one-time-token',
        ]);

        $this->assertAuthenticated();

        $user = User::where('email', 'test@example.com')->first();
        $this->assertTrue($user->hasRole('user'));
        $this->assertModelMissing($invite);

        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_a_registration_token_cannot_be_used_twice()
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $member = User::factory()->create();
        $member->registrationTokens()->create(['token' => 'one-time-token']);

        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'registration_token' => 'one-time-token',
        ]);

        auth()->logout();

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'registration_token' => 'one-time-token',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('registration_token');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'second@example.com']);
    }

    public function test_registration_rejects_an_unknown_token()
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'registration_token' => 'not-a-token',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('registration_token');
        $this->assertGuest();
    }
}
