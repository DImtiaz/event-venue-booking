<?php

namespace App\Providers;

use App\Models\User;
use App\Sms\LogSmsDriver;
use App\Sms\SmsDriver;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsDriver::class, LogSmsDriver::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGates();
        $this->configureRateLimits();
    }

    /** Public enquiries: a few per visitor every 10 minutes, and a daily cap. */
    protected function configureRateLimits(): void
    {
        RateLimiter::for('enquiries', fn (Request $request): array => [
            Limit::perMinutes(10, 5)->by('enquiry:'.$request->ip()),
            Limit::perDay(20)->by('enquiry-day:'.$request->ip()),
        ]);
    }

    /**
     * Role gates. `admin` guards owner-only areas: settings, users, reports,
     * revenue figures and the activity log. Managers never pass it.
     */
    protected function configureGates(): void
    {
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-revenue', fn (User $user): bool => $user->isAdmin());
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
