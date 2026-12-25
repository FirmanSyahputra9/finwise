<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = collect(explode(',', (string) $request->header('Accept-Language')))
            ->map(fn (string $language): string => strtolower(substr(trim(explode(';', $language)[0]), 0, 2)))
            ->first(fn (string $language): bool => in_array($language, ['id', 'en', 'ja'], true));

        app()->setLocale($locale ?? 'id');
        Carbon::setLocale(app()->getLocale());

        return $next($request);
    }
}
