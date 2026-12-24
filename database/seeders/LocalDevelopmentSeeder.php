<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class LocalDevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $superAdmin = Role::where('slug', 'super-admin')->firstOrFail();
        $userRole = Role::where('slug', 'user')->firstOrFail();

        for ($i = 0; $i < 10; $i++) {
            $user = User::firstOrCreate(
                ['email' => 'test'.$i.'@example.com'],
                [
                    'name' => 'Test User'.$i,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]
            );

            $user->roles()->sync(
                $i === 0 ? [$superAdmin->id, $userRole->id] : [$userRole->id]
            );
        }
    }
}
