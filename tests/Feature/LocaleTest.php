<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AdminForcedPasswordReset;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_login_page_uses_the_browser_language_without_setting_a_cookie()
    {
        $response = $this->withHeaders(['Accept-Language' => 'fr'])
            ->get(route('login'));

        $response->assertOk()
            ->assertCookieMissing('locale')
            ->assertInertia(fn ($page) => $page
                ->component('auth/login')
                ->where('locale', 'fr')
                ->where('lang.auth.login_title', 'Connectez-vous à votre compte')
                ->where('lang.auth.login', 'Connexion'));
    }

    public function test_a_guest_can_store_only_the_language_code_in_the_locale_cookie()
    {
        $response = $this->from(route('login'))
            ->post('/lang', ['lang' => 'it']);

        $response->assertRedirect(route('login'));
        $response->assertPlainCookie('locale', 'it');

        $cookie = $response->getCookie('locale', false);
        $this->assertNotNull($cookie);
        $this->assertSame('it', $cookie->getValue());
        $this->assertFalse($cookie->isHttpOnly());

        $this->withUnencryptedCookie('locale', 'it')
            ->get(route('login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/login')
                ->where('locale', 'it')
                ->where('lang.auth.login_title', 'Accedi al tuo account')
                ->where('lang.auth.login', 'Accedi'));
    }

    public function test_a_signed_in_user_with_no_saved_language_receives_translations_on_the_first_page()
    {
        $user = User::factory()->withoutTwoFactor()->create(['lang' => null]);

        $this->actingAs($user)
            ->withHeaders(['Accept-Language' => 'fr'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('locale', 'fr')
                ->where('lang.dashboard.title', 'Tableau de bord')
                ->where('lang.menu.dashboard', 'Tableau de bord')
                ->where('lang.search.placeholder', 'Rechercher des jeux...'));
    }

    public function test_a_stored_locale_header_wins_over_the_saved_user_language()
    {
        $user = User::factory()->withoutTwoFactor()->create(['lang' => 'de']);

        $this->actingAs($user)
            ->withHeaders(['X-Locale' => 'it'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('locale', 'it')
                ->where('lang.dashboard.title', 'Cruscotto')
                ->where('lang.search.placeholder', 'Cerca giochi...'));
    }

    public function test_a_locale_cookie_wins_over_the_saved_user_language()
    {
        $user = User::factory()->withoutTwoFactor()->create(['lang' => 'de']);

        $this->actingAs($user)
            ->withUnencryptedCookie('locale', 'fr')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('locale', 'fr')
                ->where('lang.dashboard.title', 'Tableau de bord')
                ->where('lang.search.placeholder', 'Rechercher des jeux...'));
    }

    public function test_signed_in_pages_use_the_same_locale_header()
    {
        $user = User::factory()->withoutTwoFactor()->create(['lang' => 'de']);

        $this->actingAs($user);

        $this->withHeaders(['X-Locale' => 'it'])
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('welcome')
                ->where('locale', 'it')
                ->where('lang.welcome.title', 'Piattaforma di valutazione dei giochi da tavolo'));

        $this->withHeaders(['X-Locale' => 'it'])
            ->get('/search')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('search')
                ->where('locale', 'it')
                ->where('lang.search.title', 'Cerca giochi'));

        $this->withHeaders(['X-Locale' => 'it'])
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/profile')
                ->where('locale', 'it')
                ->where('lang.settings.profile_settings', 'Impostazioni del profilo')
                ->missing('lang.welcome'));
    }

    public function test_the_same_page_reloads_translations_after_the_locale_header_changes()
    {
        $user = User::factory()->withoutTwoFactor()->create(['lang' => 'de']);

        $this->actingAs($user);

        $this->withHeaders(['X-Locale' => 'de'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'de')
                ->where('lang.dashboard.title', 'Übersicht'));

        $this->withHeaders(['X-Locale' => 'it'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('locale', 'it')
                ->where('lang.dashboard.title', 'Cruscotto'));
    }

    public function test_an_api_request_uses_the_locale_header()
    {
        $user = User::factory()->withoutTwoFactor()->create(['lang' => 'de']);

        $this->actingAs($user)
            ->withHeaders(['X-Locale' => 'fr'])
            ->getJson('/api/questions')
            ->assertOk();

        $this->assertSame('fr', app()->getLocale());
    }

    public function test_password_reset_notifications_use_the_user_locale()
    {
        Notification::fake();

        $user = User::factory()->create(['lang' => 'fr']);

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) {
            return $notification->locale === 'fr';
        });
    }

    public function test_forced_password_reset_notifications_use_the_user_locale()
    {
        Notification::fake();

        $user = User::factory()->create([
            'lang' => 'it',
            'must_change_password' => true,
        ]);

        $this->post(route('password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, AdminForcedPasswordReset::class, function ($notification) {
            return $notification->locale === 'it';
        });
    }

    public function test_italian_language_files_match_the_english_set()
    {
        $english = collect(glob(lang_path('en/*.php')))
            ->map(fn (string $file) => basename($file))
            ->sort()
            ->values();
        $italian = collect(glob(lang_path('it/*.php')))
            ->map(fn (string $file) => basename($file))
            ->sort()
            ->values();

        $this->assertSame($english->all(), $italian->all());
        $this->assertFileExists(lang_path('it.json'));
    }
}
