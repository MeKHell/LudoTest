<?php

use App\Http\Controllers\Auth\ForcedPasswordResetController;
use App\Models\Game;
use App\Services\GameService;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::get('password/forced', [ForcedPasswordResetController::class, 'create'])->name('password.forced');
});

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        syncLangFiles(['dashboard', 'menu', 'search']);

        return Inertia::render('dashboard');
    })->name('dashboard');

    Route::get('/', function () {
        syncLangFiles(['welcome', 'auth', 'menu', 'search']);

        return Inertia::render(
            'welcome',
        );
    })->name('home');

    Route::get('game/{src}/{id}', function ($src, $id) {
        $name = request()->query('name');
        $game = app(GameService::class)->ensureGameInDb($id, $src, $name);

        return redirect()->route('game_internal', ['id' => $game->id]);
    })->name('game')->whereIn('src', array_keys(config('app.src_list')));

    Route::get('game/{id}', function ($id) {
        Game::findOrFail($id);
        syncLangFiles(['game', 'comment', 'menu', 'search']);

        return Inertia::render('game', ['id' => $id, 'src' => null]);
    })->name('game_internal')->whereNumber('id');

    Route::get('search', function () {
        syncLangFiles(['search', 'menu']);

        return Inertia::render('search');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
