<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use LaravelLangSyncInertia\Facades\Lang;
use LaravelLangSyncInertia\Services\LangService;
use Symfony\Component\HttpFoundation\Response;

class ResetLoadedLangFiles
{
    /**
     * Drop translation files kept from the previous request.
     *
     * The lang sync service caches files for the lifetime of the PHP process.
     * `php artisan serve` reuses that process, so a later route would otherwise
     * keep the previous route's files and language.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->forgetInstance(LangService::class);
        Lang::clearResolvedInstance(LangService::class);

        return $next($request);
    }
}
