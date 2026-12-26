<?php

namespace App\Actions\Fortify;

use App\Models\RegistrationToken;
use App\Models\Role;
use App\Models\User;
use App\Support\AppLocale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
            'registration_token' => ['required', 'string', 'max:64'],
        ])->validate();

        return DB::transaction(function () use ($input) {
            $invite = RegistrationToken::query()
                ->where('token', $input['registration_token'])
                ->lockForUpdate()
                ->first();

            if ($invite === null) {
                throw ValidationException::withMessages([
                    'registration_token' => 'This invite token is invalid.',
                ]);
            }

            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
                'lang' => AppLocale::cookieChoice(request()),
            ]);

            $userRole = Role::where('slug', 'user')->first();
            if ($userRole) {
                $user->roles()->attach($userRole);
            }

            $invite->delete();

            return $user;
        });
    }
}
