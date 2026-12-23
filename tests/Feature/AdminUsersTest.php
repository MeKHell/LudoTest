<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminForcedPasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // APP_URL in this environment has no scheme, which makes the first request miss every route.
        config(['app.url' => 'http://localhost']);
        URL::forceRootUrl('http://localhost');
    }

    public function test_guests_and_regular_users_cannot_open_the_accounts_page()
    {
        $this->get(route('admin.users.index', absolute: false))->assertRedirect(route('login'));

        $member = $this->userWithRole('user');

        $this->actingAs($member)
            ->get(route('admin.users.index', absolute: false))
            ->assertForbidden();
    }

    public function test_an_admin_can_open_the_accounts_page()
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.users.index', absolute: false))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('admin/users')->has('users'));
    }

    public function test_an_admin_can_suspend_reactivate_and_force_a_password_change()
    {
        $admin = $this->userWithRole('admin');
        $member = $this->userWithRole('user');
        $this->storeSession($member);

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $member, absolute: false))
            ->assertRedirect();

        $this->assertNotNull($member->fresh()->suspended_at);
        $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);

        $this->actingAs($admin)
            ->patch(route('admin.users.reactivate', $member, absolute: false))
            ->assertRedirect();

        $this->assertNull($member->fresh()->suspended_at);

        $this->storeSession($member);
        Notification::fake();

        $this->actingAs($admin)
            ->post(route('admin.users.force-password', $member, absolute: false))
            ->assertRedirect();

        $this->assertTrue($member->fresh()->must_change_password);
        $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
        $this->assertTrue(Hash::check('password', $member->fresh()->password));
        Notification::assertSentTo($member, AdminForcedPasswordReset::class);
    }

    public function test_an_admin_can_delete_a_user()
    {
        $admin = $this->userWithRole('admin');
        $member = $this->userWithRole('user');

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $member, absolute: false), [
                'name' => $member->name,
            ])
            ->assertRedirect();

        $this->assertModelMissing($member);
    }

    public function test_deleting_an_account_requires_the_account_name()
    {
        $admin = $this->userWithRole('admin');
        $member = $this->userWithRole('user');

        $this->actingAs($admin)
            ->from(route('admin.users.index', absolute: false))
            ->delete(route('admin.users.destroy', $member, absolute: false))
            ->assertRedirect(route('admin.users.index', absolute: false))
            ->assertSessionHasErrors('name');

        $this->assertModelExists($member);

        $this->actingAs($admin)
            ->from(route('admin.users.index', absolute: false))
            ->delete(route('admin.users.destroy', $member, absolute: false), [
                'name' => 'wrong name',
            ])
            ->assertRedirect(route('admin.users.index', absolute: false))
            ->assertSessionHasErrors('name');

        $this->assertModelExists($member);
    }

    public function test_a_suspended_user_cannot_log_in_and_an_open_session_is_logged_out()
    {
        $member = $this->userWithRole('user');
        $member->forceFill(['suspended_at' => now()])->save();

        $this->post(route('login.store', absolute: false), [
            'email' => $member->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $member->forceFill(['suspended_at' => null])->save();
        $this->actingAs($member);
        $member->forceFill(['suspended_at' => now()])->save();

        $this->get(route('dashboard', absolute: false))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_user_who_must_reset_their_password_cannot_log_in_until_they_use_the_email_link()
    {
        $member = $this->userWithRole('user');
        $member->forceFill(['must_change_password' => true])->save();

        $this->post(route('login.store', absolute: false), [
            'email' => $member->email,
            'password' => 'password',
        ])->assertRedirect(route('password.forced'));

        $this->assertGuest();

        $this->get(route('password.forced', absolute: false))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/forced-password-reset'));

        $this->actingAs($member)
            ->get(route('dashboard', absolute: false))
            ->assertRedirect(route('password.forced'));

        $this->assertGuest();
    }

    public function test_resetting_the_password_from_the_email_link_clears_the_forced_reset()
    {
        Notification::fake();

        $member = $this->userWithRole('user');
        $member->forceFill(['must_change_password' => true])->save();

        $this->post(route('password.email', absolute: false), [
            'email' => $member->email,
        ]);

        Notification::assertSentTo($member, AdminForcedPasswordReset::class, function ($notification) use ($member) {
            $this->post(route('password.update', absolute: false), [
                'token' => $notification->token,
                'email' => $member->email,
                'password' => 'new-password-1',
                'password_confirmation' => 'new-password-1',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->assertFalse($member->fresh()->must_change_password);
        $this->assertTrue(Hash::check('new-password-1', $member->fresh()->password));

        $this->post(route('login.store', absolute: false), [
            'email' => $member->email,
            'password' => 'new-password-1',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_an_admin_cannot_change_roles_or_manage_a_super_admin_or_themselves()
    {
        $admin = $this->userWithRole('admin');
        $member = $this->userWithRole('user');
        $superAdmin = $this->userWithRole('super-admin');

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $member, absolute: false), ['admin' => true])
            ->assertForbidden();

        $this->assertFalse($member->fresh()->hasRole('admin'));

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $superAdmin, absolute: false))
            ->assertForbidden();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $superAdmin, absolute: false), [
                'name' => $superAdmin->name,
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('admin.users.suspend', $admin, absolute: false))
            ->assertForbidden();
    }

    public function test_a_super_admin_can_grant_and_revoke_the_admin_role()
    {
        $superAdmin = $this->userWithRole('super-admin');
        $member = $this->userWithRole('user');

        $this->actingAs($superAdmin)
            ->patch(route('admin.users.role.update', $member, absolute: false), ['admin' => true])
            ->assertRedirect();

        $this->assertTrue($member->fresh()->hasRole('admin'));

        $this->actingAs($superAdmin)
            ->patch(route('admin.users.role.update', $member, absolute: false), ['admin' => false])
            ->assertRedirect();

        $this->assertFalse($member->fresh()->hasRole('admin'));
        $this->assertTrue($member->fresh()->hasRole('user'));
    }

    public function test_the_last_super_admin_cannot_be_removed()
    {
        $superAdmin = $this->userWithRole('super-admin');
        $otherSuperAdmin = $this->userWithRole('super-admin');

        $this->actingAs($superAdmin)
            ->delete(route('admin.users.destroy', $otherSuperAdmin, absolute: false), [
                'name' => $otherSuperAdmin->name,
            ])
            ->assertRedirect();

        $this->assertModelMissing($otherSuperAdmin);

        $this->actingAs($superAdmin)
            ->delete(route('admin.users.destroy', $superAdmin, absolute: false), [
                'name' => $superAdmin->name,
            ])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->patch(route('admin.users.suspend', $superAdmin, absolute: false))
            ->assertForbidden();

        $this->assertNotNull($superAdmin->fresh());
        $this->assertNull($superAdmin->fresh()->suspended_at);
        $this->assertTrue($superAdmin->fresh()->isSuperAdmin());
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->withoutTwoFactor()->create();
        $user->roles()->attach(Role::where('slug', $slug)->firstOrFail());

        if ($slug !== 'user') {
            $user->roles()->attach(Role::where('slug', 'user')->firstOrFail());
        }

        return $user;
    }

    private function storeSession(User $user): void
    {
        DB::table('sessions')->insert([
            'id' => 'session-'.$user->id,
            'user_id' => $user->id,
            'payload' => 'test',
            'last_activity' => time(),
        ]);
    }
}
