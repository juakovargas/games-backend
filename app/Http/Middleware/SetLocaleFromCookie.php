<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('games_locale', config('app.locale', 'es'));

        if (! in_array($locale, ['en', 'es'], true)) {
            $locale = 'es';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
