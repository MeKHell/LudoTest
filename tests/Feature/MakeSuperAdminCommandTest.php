<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MakeSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_command_grants_the_super_admin_role_to_an_existing_user()
    {
        $user = User::factory()->create(['email' => 'admin@example.com']);

        $this->artisan('user:make-super-admin', ['email' => 'admin@example.com'])
            ->assertSuccessful();

        $this->assertTrue($user->fresh()->isSuperAdmin());
    }

    public function test_command_fails_when_the_email_does_not_exist()
    {
        $this->artisan('user:make-super-admin', ['email' => 'missing@example.com'])
            ->expectsOutput('No user exists with that email.')
            ->assertFailed();
    }
}
