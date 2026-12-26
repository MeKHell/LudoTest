<?php

namespace App\Http\Middleware;

use App\Support\AppLocale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleLanguage
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = AppLocale::resolve($request);

        app()->setLocale($locale);

        if ($request->user() && $request->hasSession()) {
            $request->session()->put('locale', $locale);
        }

        return $next($request);
    }
}
