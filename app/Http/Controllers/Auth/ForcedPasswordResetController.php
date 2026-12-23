<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class ForcedPasswordResetController extends Controller
{
    public function create(): Response
    {
        syncLangFiles(['auth']);

        return Inertia::render('auth/forced-password-reset');
    }
}
