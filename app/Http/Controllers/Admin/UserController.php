<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        syncLangFiles(['admin', 'menu', 'search']);

        $actor = $request->user();
        $superAdminCount = User::query()
            ->whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))
            ->count();

        $users = User::query()
            ->with('roles')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => $this->present($actor, $user, $superAdminCount));

        return Inertia::render('admin/users', [
            'users' => $users,
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $this->assertCanChangeRole($request->user(), $user);

        $validated = $request->validate([
            'admin' => ['required', 'boolean'],
        ]);

        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $userRole = Role::where('slug', 'user')->firstOrFail();

        if ($validated['admin']) {
            $user->roles()->syncWithoutDetaching([$adminRole->id]);
        } else {
            $user->roles()->detach($adminRole->id);
            $user->unsetRelation('roles');

            if (! $user->hasRole('user') && ! $user->isSuperAdmin()) {
                $user->roles()->attach($userRole);
            }
        }

        return back();
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->assertCanManage($request->user(), $user);
        abort_if($user->isLastSuperAdmin(), 403);

        $user->suspended_at = now();
        $user->save();
        $this->deleteSessions($user);

        return back();
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $this->assertCanManage($request->user(), $user);

        $user->suspended_at = null;
        $user->save();

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->assertCanManage($request->user(), $user);
        abort_if($user->isLastSuperAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string'],
        ]);

        if ($validated['name'] !== $user->name) {
            return back()->withErrors([
                'name' => 'The account name did not match.',
            ]);
        }

        $this->deleteSessions($user);
        $user->delete();

        return back();
    }

    public function forcePasswordChange(Request $request, User $user): RedirectResponse
    {
        $this->assertCanManage($request->user(), $user);

        $user->must_change_password = true;
        $user->save();
        $this->deleteSessions($user);

        $token = Password::broker()->createToken($user);
        $user->sendPasswordResetNotification($token);

        return back();
    }

    private function assertCanManage(User $actor, User $target): void
    {
        abort_unless($actor->canManageAccount($target), 403);
    }

    private function assertCanChangeRole(User $actor, User $target): void
    {
        abort_if($actor->is($target) || $target->isSuperAdmin(), 403);
    }

    private function deleteSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(User $actor, User $user, int $superAdminCount): array
    {
        $canManage = $actor->canManageAccount($user);
        $isLastSuperAdmin = $user->isSuperAdmin() && $superAdminCount <= 1;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roles->pluck('slug')->values(),
            'suspended' => $user->suspended_at !== null,
            'must_change_password' => (bool) $user->must_change_password,
            'can_manage' => $canManage,
            'can_suspend' => $canManage && $user->suspended_at === null && ! $isLastSuperAdmin,
            'can_reactivate' => $canManage && $user->suspended_at !== null,
            'can_delete' => $canManage && ! $isLastSuperAdmin,
            'can_force_password' => $canManage,
            'can_change_role' => $actor->isSuperAdmin() && ! $user->is($actor) && ! $user->isSuperAdmin(),
            'is_admin' => $user->hasRole('admin'),
        ];
    }
}
