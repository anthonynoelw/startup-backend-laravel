<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    private const AUTH_ATTEMPTS_KEY_IP_MINUTE = 'ip-minute:';

    private const AUTH_ATTEMPTS_KEY_IP_HOUR = 'ip-hour:';

    private const AUTH_ATTEMPTS_KEY_MINUTE = 'minute:';

    private const AUTH_ATTEMPTS_KEY_HOUR = 'hour:';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        $this->configureRateLimiting();
        $this->configurePasswordDefaults();
    }

    private function configurePasswordDefaults(): void
    {
        Password::defaults(function () {
            $rule = Password::min(8);

            return $this->app->isProduction()
                ? $rule->mixedCase()->uncompromised()
                : $rule;
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('web', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('filament', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('few-requests', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('auth-attempts', function (Request $request) {
            $email = trim((string) $request->input('email', ''));

            $limits = [
                Limit::perMinute(5)->by(self::AUTH_ATTEMPTS_KEY_IP_MINUTE.$request->ip()),
                Limit::perHour(15)->by(self::AUTH_ATTEMPTS_KEY_IP_HOUR.$request->ip()),
            ];

            if ($email !== '') {
                $email = strtolower($email);
                $limits[] = Limit::perMinute(5)->by(self::AUTH_ATTEMPTS_KEY_MINUTE.$email.'|'.$request->ip());
                $limits[] = Limit::perHour(15)->by(self::AUTH_ATTEMPTS_KEY_HOUR.$email);
            }

            return $limits;
        });
    }
}
