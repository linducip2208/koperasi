<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Locale dari settings koperasi (general.locale), fallback config. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $locale = Setting::get('locale', config('app.locale', 'id'), 'general');
            if (in_array($locale, ['id', 'en'], true)) {
                app()->setLocale($locale);
                Carbon::setLocale($locale === 'id' ? 'id' : 'en');
            }
        } catch (\Throwable) {
        }

        return $next($request);
    }
}
