<?php

namespace App\Providers;

use App\Models\package;
use App\Policies\PackagePolicy;
use App\Support\RoleTwoFactor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEvent;

class AppServiceProvider extends ServiceProvider
{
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
        $this->configureDefaults();

        Gate::policy(package::class, PackagePolicy::class);

        // Nederlandse URL's, bijvoorbeeld /zendingen/nieuw en /zendingen/1/bewerken.
        Route::resourceVerbs(['create' => 'nieuw', 'edit' => 'bewerken']);

        // Testhulp: één 2FA per rol (zie RoleTwoFactor).
        Event::listen(
            [
                TwoFactorAuthenticationConfirmed::class,
                TwoFactorAuthenticationDisabled::class,
                RecoveryCodesGenerated::class,
                RecoveryCodeReplaced::class,
            ],
            fn (TwoFactorAuthenticationEvent|RecoveryCodesGenerated|RecoveryCodeReplaced $event) => RoleTwoFactor::shareFrom($event->user),
        );
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
