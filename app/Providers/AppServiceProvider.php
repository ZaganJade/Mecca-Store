<?php

namespace App\Providers;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Catalog\Infrastructure\FixtureProductCatalog;
use App\Modules\Catalog\Infrastructure\FixtureSkuCatalog;
use App\Modules\Checkout\Listeners\MergeGuestCartOnLogin;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Inventory\Infrastructure\FixtureStockAvailability;
use App\Modules\Order\Actions\ApplyOrderTransition;
use App\Modules\Order\Contracts\OrderTransitions;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
        // AD-14: ganti ke StockBalanceAvailability saat Story 2.4/4.1 merge.
        $this->app->bind(StockAvailability::class, FixtureStockAvailability::class);
        $this->app->bind(OrderTransitions::class, ApplyOrderTransition::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Listener modul Checkout tidak berada di app/Listeners, jadi didaftarkan eksplisit.
        Event::listen(Login::class, MergeGuestCartOnLogin::class);

        $this->configureDefaults();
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
