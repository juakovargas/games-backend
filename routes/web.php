<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Http\Request;
use App\Http\Middleware\SetLocaleFromCookie;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'es', 'fr'], true), 404);

    return redirect()->back()->withCookie(Cookie::forever(SetLocaleFromCookie::COOKIE_NAME, $locale));
})->name('language.switch');

Route::post('/admin/locale', function (Request $request) {
    $validated = $request->validate([
        'locale' => ['required', 'in:es,en,fr'],
    ]);

    return redirect()
        ->back()
        ->withCookie(Cookie::make(
            SetLocaleFromCookie::COOKIE_NAME,
            $validated['locale'],
            60 * 24 * 365,
            null,
            null,
            null,
            true,
        ));
})->name('admin.locale.switch');
