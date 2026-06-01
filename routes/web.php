<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cookie;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'es'], true), 404);

    return redirect()->back()->withCookie(Cookie::forever('games_locale', $locale));
})->name('language.switch');
