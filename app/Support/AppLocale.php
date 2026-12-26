<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

class AppLocale
{
    public const COOKIE = 'locale';

    /**
     * @return list<string>
     */
    public static function available(): array
    {
        return array_values(config('app.available_locales', []));
    }

    public static function isAvailable(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, self::available(), true);
    }

    public static function fallback(): string
    {
        $fallback = config('app.fallback_locale');

        return self::isAvailable($fallback) ? $fallback : 'en';
    }

    public static function resolve(Request $request): string
    {
        $header = $request->header('X-Locale');

        if (self::isAvailable($header)) {
            return $header;
        }

        $cookie = self::cookieChoice($request);

        if ($cookie !== null) {
            return $cookie;
        }

        $user = $request->user();

        if ($user && self::isAvailable($user->lang)) {
            return $user->lang;
        }

        foreach ($request->getLanguages() as $language) {
            $short = strtolower(substr(str_replace('_', '-', $language), 0, 2));

            if (self::isAvailable($short)) {
                return $short;
            }
        }

        return self::fallback();
    }

    public static function cookieChoice(Request $request): ?string
    {
        $cookie = $request->cookie(self::COOKIE);

        return self::isAvailable($cookie) ? $cookie : null;
    }

    public static function rememberIfEmpty(User $user, Request $request): void
    {
        if (self::isAvailable($user->lang)) {
            return;
        }

        $choice = self::cookieChoice($request);

        if ($choice === null) {
            return;
        }

        $user->forceFill(['lang' => $choice])->save();
    }

    public static function makeCookie(string $lang): Cookie
    {
        return cookie(self::COOKIE, $lang, 60 * 24 * 365, httpOnly: false);
    }

    public static function forUser(User $user): string
    {
        if (self::isAvailable($user->lang)) {
            return $user->lang;
        }

        $request = request();

        if ($request instanceof Request) {
            return self::resolve($request);
        }

        return self::fallback();
    }
}
