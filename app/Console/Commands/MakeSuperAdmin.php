<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class MakeSuperAdmin extends Command
{
    protected $signature = 'user:make-super-admin {email}';

    protected $description = 'Grant the super-admin role to an existing user';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No user exists with that email.');

            return self::FAILURE;
        }

        $role = Role::where('slug', 'super-admin')->first();

        if ($role === null) {
            $this->error('The super-admin role is missing. Run the role seeder.');

            return self::FAILURE;
        }

        $user->roles()->syncWithoutDetaching([$role->id]);
        $this->info("{$user->email} is now a super-admin.");

        return self::SUCCESS;
    }
}
