<?php

namespace App\Providers;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Catalog\Infrastructure\FixtureProductCatalog;
use App\Modules\Catalog\Infrastructure\FixtureSkuCatalog;
use App\Modules\Checkout\Listeners\MergeGuestCartOnLogin;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Administration\Infrastructure\DatabaseAuditLog;
use App\Modules\Administration\Infrastructure\DatabaseSettings;
use App\Modules\Customer\Domain\CustomerAddress;
use App\Modules\Customer\Domain\CustomerAddressPolicy;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Identity\Listeners\RevokeAuthSessionOnLogout;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Infrastructure\StockBalanceAvailability;
use App\Modules\Inventory\Infrastructure\StockReservationService;
use App\Modules\Order\Actions\ApplyOrderTransition;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use App\Modules\Pricing\Infrastructure\NoAgentPriceQuote;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\Logout;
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
        // AD-14: default progresif sampai Story 2.1/2.2/2.4 menyediakan query Eloquent.
        // Ganti binding ini ke implementasi Eloquent tanpa mengubah kontrak ProductCatalog.
        $this->app->bind(ProductCatalog::class, FixtureProductCatalog::class);
        $this->app->bind(SkuCatalog::class, FixtureSkuCatalog::class);
        $this->app->bind(StockAvailability::class, StockBalanceAvailability::class);
        $this->app->bind(AgentPriceQuote::class, NoAgentPriceQuote::class);
        $this->app->singleton(Settings::class, DatabaseSettings::class);
        $this->app->singleton(AuditLog::class, DatabaseAuditLog::class);
        $this->app->bind(OrderTransitions::class, ApplyOrderTransition::class);
        $this->app->bind(StockAvailability::class, StockBalanceAvailability::class);
        $this->app->bind(StockReservations::class, StockReservationService::class);
        $this->app->bind(AgentPriceQuote::class, NoAgentPriceQuote::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Listener modul Checkout tidak berada di app/Listeners, jadi didaftarkan eksplisit.
        Event::listen(Login::class, MergeGuestCartOnLogin::class);

        $this->configureDefaults();
        IdentityGates::register();
        Gate::policy(CustomerAddress::class, CustomerAddressPolicy::class);
        Event::listen(Logout::class, RevokeAuthSessionOnLogout::class);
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

        Password::defaults(
            fn (): ?Password => app()->isProduction()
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
