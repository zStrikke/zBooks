<?php

namespace App\Providers;

use App\Actions\Fortify\AuthenticateUser;
use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Auth\LoginRateLimiter;
use App\Http\Responses\EmailVerificationNotificationSentResponse;
use App\Http\Responses\FailedPasswordResetLinkRequestResponse;
use App\Http\Responses\PasswordUpdateResponse;
use App\Http\Responses\RegisterResponse;
use App\Http\Responses\VerifyEmailResponse;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\EmailVerificationNotificationSentResponse as VerificationSentContract;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedResetLinkContract;
use Laravel\Fortify\Contracts\PasswordUpdateResponse as PasswordUpdateContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

/**
 * Fortify sin vistas (ADR-0012): pone las acciones y las rutas POST y de
 * verificación; las pantallas son vistas Blade propias (routes/web.php).
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
        $this->app->singleton(VerifyEmailResponseContract::class, VerifyEmailResponse::class);
        $this->app->singleton(VerificationSentContract::class, EmailVerificationNotificationSentResponse::class);
        $this->app->bind(FailedResetLinkContract::class, FailedPasswordResetLinkRequestResponse::class);
        $this->app->singleton(PasswordUpdateContract::class, PasswordUpdateResponse::class);
        // Los intentos de login cuentan por persona, buscada como en el login (#360)
        $this->app->bind(FortifyLoginRateLimiter::class, LoginRateLimiter::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::authenticateUsing(new AuthenticateUser);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
    }
}
