<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    /**
     * Mengatur bahasa aplikasi berdasarkan preferensi pengguna, session, atau header API.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLanguages = ['id', 'en'];

        $locale = config('app.locale', 'id');

        if ($request->hasSession() && $request->session()->has('locale')) {
            $locale = $request->session()->get('locale');
        } elseif ($request->is('api/*')) {
            $headerLang = $request->getPreferredLanguage($supportedLanguages);
            if ($headerLang && $request->hasHeader('Accept-Language')) {
                $locale = $headerLang;
            }
        }

        // Preferensi akun menjadi prioritas ketika pengguna terautentikasi.
        $user = $request->user();
        if ($user && in_array($user->preferred_language, $supportedLanguages, true)) {
            $locale = $user->preferred_language;
        }

        if (! in_array($locale, $supportedLanguages, true)) {
            $locale = 'id';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
