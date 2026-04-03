<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    private const EMAIL_VERIFICATION_KEY_USER_MINUTE = 'email-verification:user-minute:';

    private const EMAIL_VERIFICATION_KEY_USER_HOUR = 'email-verification:user-hour:';

    private const EMAIL_VERIFICATION_KEY_IP_MINUTE = 'email-verification:ip-minute:';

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
        $this->configureEmailVerificationUrls();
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

        RateLimiter::for('email-verification', function (Request $request) {
            $userId = $request->user()?->getAuthIdentifier();

            if ($userId !== null) {
                return [
                    Limit::perMinute(3)->by(self::EMAIL_VERIFICATION_KEY_USER_MINUTE.$userId),
                    Limit::perHour(10)->by(self::EMAIL_VERIFICATION_KEY_USER_HOUR.$userId),
                ];
            }

            return Limit::perMinute(3)->by(self::EMAIL_VERIFICATION_KEY_IP_MINUTE.$request->ip());
        });
    }

    private function configureEmailVerificationUrls(): void
    {
        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            $relativeSignedUrl = URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
                absolute: false
            );

            return url($relativeSignedUrl);
        });
    }
}
