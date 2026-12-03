<?php

namespace App\Providers;

use App\Modules\Customer\Domain\CustomerAddress;
use App\Modules\Customer\Domain\CustomerAddressPolicy;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Infrastructure\StockBalanceAvailability;
use App\Modules\Inventory\Infrastructure\StockReservationService;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use App\Modules\Pricing\Infrastructure\NoAgentPriceQuote;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StockAvailability::class, StockBalanceAvailability::class);
        $this->app->bind(StockReservations::class, StockReservationService::class);
        $this->app->bind(AgentPriceQuote::class, NoAgentPriceQuote::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        IdentityGates::register();
        Gate::policy(CustomerAddress::class, CustomerAddressPolicy::class);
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
