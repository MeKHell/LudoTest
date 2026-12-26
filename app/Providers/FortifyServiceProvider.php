<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Support\AppLocale;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->instance(LoginResponse::class, new class implements LoginResponse
        {
            public function toResponse($request)
            {
                $user = $request->user();

                if ($user && $request->hasSession()) {
                    AppLocale::rememberIfEmpty($user, $request);
                    $user->refresh();
                    $request->session()->put('locale', AppLocale::resolve($request));
                }

                return redirect(config('fortify.home'));
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->input(Fortify::username()))->first();

            if ($user === null || ! Hash::check($request->password, $user->password)) {
                return null;
            }

            if ($user->suspended_at !== null) {
                throw ValidationException::withMessages([
                    'email' => __('auth.suspended'),
                ]);
            }

            if ($user->must_change_password) {
                throw new HttpResponseException(
                    redirect()->route('password.forced')
                );
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(function (Request $request) {
            syncLangFiles(['auth']);

            return Inertia::render('auth/login', [
                'canResetPassword' => Features::enabled(Features::resetPasswords()),
                'canRegister' => Features::enabled(Features::registration()),
                'status' => $request->hasSession() ? $request->session()->get('status') : null,
            ]);
        });

        Fortify::resetPasswordView(function (Request $request) {
            syncLangFiles(['auth']);

            return Inertia::render('auth/reset-password', [
                'email' => $request->email,
                'token' => $request->route('token'),
            ]);
        });

        Fortify::requestPasswordResetLinkView(function (Request $request) {
            syncLangFiles(['auth']);

            return Inertia::render('auth/forgot-password', [
                'status' => $request->hasSession() ? $request->session()->get('status') : null,
            ]);
        });

        Fortify::verifyEmailView(function (Request $request) {
            syncLangFiles(['auth']);

            return Inertia::render('auth/verify-email', [
                'status' => $request->hasSession() ? $request->session()->get('status') : null,
            ]);
        });

        Fortify::registerView(function () {
            syncLangFiles(['auth']);

            return Inertia::render('auth/register');
        });

        Fortify::twoFactorChallengeView(function () {
            syncLangFiles(['auth']);

            return Inertia::render('auth/two-factor-challenge');
        });

        Fortify::confirmPasswordView(function () {
            syncLangFiles(['auth']);

            return Inertia::render('auth/confirm-password');
        });
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('registration', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('search', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });
    }
}
