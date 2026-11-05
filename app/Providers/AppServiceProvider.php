<?php

namespace App\Providers;

use App\Models\User;
use App\Payments\PaymentGateway;
use App\Payments\TestPaymentGateway;
use App\Services\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->bind(PaymentGateway::class, TestPaymentGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRoleBindings();
        $this->configureRateLimiting();
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        // Stricter, per IP, against credential stuffing on login and register.
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));
    }

    /**
     * Role-scoped route binding: a seller id on a customer route (or vice versa) is a 404.
     */
    protected function configureRoleBindings(): void
    {
        Route::bind('customer', fn (string $value) => User::query()->customers()->findOrFail($value));
        Route::bind('seller', fn (string $value) => User::query()->sellers()->findOrFail($value));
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
