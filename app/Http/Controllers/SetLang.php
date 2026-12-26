<?php

namespace App\Http\Controllers;

use App\Support\AppLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SetLang extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $lang = $request->input('lang');

        if (! AppLocale::isAvailable($lang)) {
            $lang = AppLocale::resolve($request);
        }

        if ($request->user()) {
            $request->user()->update(['lang' => $lang]);
            $request->session()->put('locale', $lang);
        }

        app()->setLocale($lang);

        return redirect()->back()->withCookie(AppLocale::makeCookie($lang));
    }
}
