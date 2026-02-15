<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LanguageNegotiationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->negotiateLanguage($request);
        app()->setLocale($locale);

        return $next($request);
    }

    /**
     * Negotiate the best language from Accept-Language header.
     */
    protected function negotiateLanguage(Request $request): string
    {
        $acceptLanguage = $request->header('Accept-Language');

        if (! $acceptLanguage) {
            return config('app.fallback_locale', 'en');
        }

        $preferredLocales = $this->parseAcceptLanguage($acceptLanguage);
        $availableLocales = config('app.available_locales', ['en']);

        foreach ($preferredLocales as $locale) {
            // Try exact match first
            if (in_array($locale, $availableLocales)) {
                return $locale;
            }

            // Try language code without region (e.g., 'de' from 'de-DE')
            $languageCode = explode('-', $locale)[0];
            if (in_array($languageCode, $availableLocales)) {
                return $languageCode;
            }
        }

        return config('app.fallback_locale', 'en');
    }

    /**
     * Parse the Accept-Language header and return locales sorted by quality.
     */
    protected function parseAcceptLanguage(string $acceptLanguage): array
    {
        $locales = [];

        // Parse header like: "de-DE,de;q=0.9,en;q=0.8"
        $parts = explode(',', $acceptLanguage);

        foreach ($parts as $part) {
            $part = trim($part);

            if (str_contains($part, ';q=')) {
                [$locale, $quality] = explode(';q=', $part);
                $quality = (float) $quality;
            } else {
                $locale = $part;
                $quality = 1.0;
            }

            $locales[] = [
                'locale' => strtolower(trim($locale)),
                'quality' => $quality,
            ];
        }

        // Sort by quality (highest first)
        usort($locales, fn ($a, $b) => $b['quality'] <=> $a['quality']);

        return array_column($locales, 'locale');
    }
}
