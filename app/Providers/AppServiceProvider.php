<?php

namespace App\Providers;

use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Infrastructure\FixtureProductCatalog;
use App\Modules\Order\Actions\ApplyOrderTransition;
use App\Modules\Order\Contracts\OrderTransitions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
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
        $this->app->bind(OrderTransitions::class, ApplyOrderTransition::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
