<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Administration\Infrastructure\DatabaseAuditLog;
use App\Modules\Administration\Infrastructure\DatabaseSettings;
use App\Modules\Administration\Listeners\RecordQueueJobFailure;
use App\Modules\Analytics\Contracts\CampaignSourceReportReadModel;
use App\Modules\Analytics\Contracts\KpiReadModel;
use App\Modules\Analytics\Infrastructure\LiveCampaignSourceReport;
use App\Modules\Analytics\Infrastructure\LiveKpiQuery;
use App\Modules\Catalog\Contracts\CatalogRetailPrices;
use App\Modules\Catalog\Contracts\CheckoutCatalog;
use App\Modules\Catalog\Contracts\CodProducts;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Contracts\ProductCategories;
use App\Modules\Catalog\Contracts\PromotionTargetCatalog;
use App\Modules\Catalog\Contracts\SkuCatalog;
use App\Modules\Catalog\Infrastructure\EloquentCatalogRetailPrices;
use App\Modules\Catalog\Infrastructure\EloquentCheckoutCatalog;
use App\Modules\Catalog\Infrastructure\EloquentCodProducts;
use App\Modules\Catalog\Infrastructure\EloquentProductCatalog;
use App\Modules\Catalog\Infrastructure\EloquentProductCategories;
use App\Modules\Catalog\Infrastructure\EloquentPromotionTargetCatalog;
use App\Modules\Catalog\Infrastructure\EloquentSkuCatalog;
use App\Modules\Checkout\Contracts\CodEligibilityCheck;
use App\Modules\Checkout\Infrastructure\SettingsCodEligibility;
use App\Modules\Checkout\Listeners\MergeGuestCartOnLogin;
use App\Modules\Customer\Contracts\AgentDirectory;
use App\Modules\Customer\Contracts\AgentOrderRules;
use App\Modules\Customer\Contracts\ShippingAddresses;
use App\Modules\Customer\Domain\CustomerAddress;
use App\Modules\Customer\Domain\CustomerAddressPolicy;
use App\Modules\Customer\Infrastructure\AgentOrderRuleChecker;
use App\Modules\Customer\Infrastructure\EloquentAgentDirectory;
use App\Modules\Customer\Infrastructure\EloquentShippingAddresses;
use App\Modules\Identity\Actions\ChangeCustomerAccountStatus;
use App\Modules\Identity\Contracts\CustomerAccounts;
use App\Modules\Identity\Contracts\Permission;
use App\Modules\Identity\Infrastructure\IdentityGates;
use App\Modules\Identity\Listeners\RecordTwoFactorAuditLog;
use App\Modules\Identity\Listeners\RevokeAuthSessionOnLogout;
use App\Modules\Inventory\Contracts\ReservationDeadline;
use App\Modules\Inventory\Contracts\ReturnRestocks;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Inventory\Contracts\StockReservations;
use App\Modules\Inventory\Domain\Events\StockLow;
use App\Modules\Inventory\Infrastructure\EloquentReturnRestocks;
use App\Modules\Inventory\Infrastructure\PolicyReservationDeadline;
use App\Modules\Inventory\Infrastructure\StockBalanceAvailability;
use App\Modules\Inventory\Infrastructure\StockReservationService;
use App\Modules\Inventory\Listeners\CommitCodStockOnShipmentCreated;
use App\Modules\Inventory\Listeners\RestockInspectedReturn;
use App\Modules\Notification\Contracts\EmailPort;
use App\Modules\Notification\Infrastructure\MailerEmailSender;
use App\Modules\Notification\Listeners\SendOrderCancelledEmail;
use App\Modules\Notification\Listeners\SendOrderPaidEmail;
use App\Modules\Notification\Listeners\SendOrderPlacedEmail;
use App\Modules\Notification\Listeners\SendShipmentStatusNotification;
use App\Modules\Notification\Listeners\SendStockLowAlert;
use App\Modules\Order\Actions\ApplyOrderTransition;
use App\Modules\Order\Actions\CancelOrder;
use App\Modules\Order\Actions\OpenReplacementOrder;
use App\Modules\Order\Actions\PlaceCheckoutOrder;
use App\Modules\Order\Contracts\CodDeliveryHistory;
use App\Modules\Order\Contracts\OrderCancellations;
use App\Modules\Order\Contracts\OrderLedger;
use App\Modules\Order\Contracts\OrderPlacement;
use App\Modules\Order\Contracts\OrderTransitions;
use App\Modules\Order\Contracts\PaymentOrderLookup;
use App\Modules\Order\Contracts\ReplacementOrderPlacement;
use App\Modules\Order\Contracts\ReturnableOrders;
use App\Modules\Order\Domain\Events\OrderCancelled;
use App\Modules\Order\Domain\Events\OrderPlaced;
use App\Modules\Order\Infrastructure\EloquentCodDeliveryHistory;
use App\Modules\Order\Infrastructure\EloquentOrderLedger;
use App\Modules\Order\Infrastructure\EloquentPaymentOrderLookup;
use App\Modules\Order\Infrastructure\EloquentReturnableOrders;
use App\Modules\Order\Listeners\ConfirmOrderOnPaymentPaid;
use App\Modules\Order\Listeners\ExpireOrderOnPaymentExpired;
use App\Modules\Order\Listeners\UpdateOrderStatusOnShipmentStatusChanged;
use App\Modules\Payment\Actions\RequestRefund;
use App\Modules\Payment\Contracts\OrderPaymentLookup;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Contracts\Refunds;
use App\Modules\Payment\Domain\Events\PaymentExpired;
use App\Modules\Payment\Domain\Events\PaymentPaid;
use App\Modules\Payment\Infrastructure\EloquentOrderPaymentLookup;
use App\Modules\Payment\Infrastructure\MockPaymentGateway;
use App\Modules\Payment\Listeners\CreateCodSettlementOnOrderPlaced;
use App\Modules\Payment\Listeners\OpenCodReconciliationOnDeliveryFailed;
use App\Modules\Pricing\Contracts\AgentPriceQuote;
use App\Modules\Pricing\Contracts\HppLookup;
use App\Modules\Pricing\Contracts\PriceQuote;
use App\Modules\Pricing\Contracts\ProfitSnapshots;
use App\Modules\Pricing\Infrastructure\EloquentProfitSnapshots;
use App\Modules\Pricing\Infrastructure\HppVersionLookup;
use App\Modules\Pricing\Infrastructure\PriceListAgentPriceQuote;
use App\Modules\Pricing\Infrastructure\PriceListPriceQuote;
use App\Modules\Pricing\Listeners\CaptureOrderProfitSnapshot;
use App\Modules\Promotion\Contracts\OrderAttribution;
use App\Modules\Promotion\Contracts\PromotionEvaluator;
use App\Modules\Promotion\Contracts\SocialPublisherPort;
use App\Modules\Promotion\Contracts\VoucherAvailability;
use App\Modules\Promotion\Contracts\VoucherRedemptions;
use App\Modules\Promotion\Infrastructure\EloquentVoucherAvailability;
use App\Modules\Promotion\Infrastructure\EloquentVoucherRedemptions;
use App\Modules\Promotion\Infrastructure\ManualSocialPublisher;
use App\Modules\Promotion\Infrastructure\SessionOrderAttribution;
use App\Modules\Promotion\Infrastructure\VoucherPromotionEvaluator;
use App\Modules\Return\Contracts\EvidenceScanner;
use App\Modules\Return\Contracts\OpenReturns;
use App\Modules\Return\Contracts\ReturnInspectionFacts;
use App\Modules\Return\Domain\Events\ReturnInspected;
use App\Modules\Return\Infrastructure\ClamAvEvidenceScanner;
use App\Modules\Return\Infrastructure\DevelopmentEvidenceScanner;
use App\Modules\Return\Infrastructure\EloquentOpenReturns;
use App\Modules\Return\Infrastructure\EloquentReturnInspectionFacts;
use App\Modules\Return\Infrastructure\UnavailableEvidenceScanner;
use App\Modules\Return\Listeners\AttachReplacementOnShipment;
use App\Modules\Shipping\Contracts\ShippingPort;
use App\Modules\Shipping\Contracts\TrackingPort;
use App\Modules\Shipping\Domain\Events\ShipmentCreated;
use App\Modules\Shipping\Domain\Events\ShipmentStatusChanged;
use App\Modules\Shipping\Infrastructure\MockShipping;
use App\Modules\Shipping\Infrastructure\MockTrackingGateway;
use App\Support\ProviderException;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuditLog::class, DatabaseAuditLog::class);
        $this->app->bind(CustomerAccounts::class, ChangeCustomerAccountStatus::class);
        $this->app->bind(Settings::class, DatabaseSettings::class);
        $this->app->bind(KpiReadModel::class, LiveKpiQuery::class);
        $this->app->bind(CampaignSourceReportReadModel::class, LiveCampaignSourceReport::class);
        $this->app->bind(EmailPort::class, MailerEmailSender::class);
        $this->app->bind(OrderTransitions::class, ApplyOrderTransition::class);
        $this->app->bind(OrderCancellations::class, CancelOrder::class);
        $this->app->bind(StockAvailability::class, StockBalanceAvailability::class);
        $this->app->bind(AgentPriceQuote::class, PriceListAgentPriceQuote::class);
        $this->app->bind(AgentOrderRules::class, AgentOrderRuleChecker::class);
        $this->app->bind(AgentDirectory::class, EloquentAgentDirectory::class);
        $this->app->bind(CatalogRetailPrices::class, EloquentCatalogRetailPrices::class);
        $this->app->bind(HppLookup::class, HppVersionLookup::class);
        $this->app->bind(PriceQuote::class, PriceListPriceQuote::class);
        $this->app->bind(ProfitSnapshots::class, EloquentProfitSnapshots::class);
        $this->app->bind(OrderLedger::class, EloquentOrderLedger::class);
        $this->app->bind(CodEligibilityCheck::class, SettingsCodEligibility::class);
        $this->app->bind(CheckoutCatalog::class, EloquentCheckoutCatalog::class);

        $this->app->bind(PromotionTargetCatalog::class, EloquentPromotionTargetCatalog::class);
        $this->app->bind(ShippingAddresses::class, EloquentShippingAddresses::class);
        $this->app->bind(ShippingPort::class, function (): ShippingPort {
            if (config('services.shipping.driver') !== 'mock') {
                throw new ProviderException('shipping_driver_unavailable', false);
            }

            return $this->app->make(MockShipping::class);
        });
        $this->app->bind(OrderAttribution::class, SessionOrderAttribution::class);
        $this->app->bind(SocialPublisherPort::class, ManualSocialPublisher::class);
        $this->app->bind(PromotionEvaluator::class, VoucherPromotionEvaluator::class);
        $this->app->bind(VoucherRedemptions::class, EloquentVoucherRedemptions::class);
        $this->app->bind(VoucherAvailability::class, EloquentVoucherAvailability::class);
        $this->app->bind(ProductCategories::class, EloquentProductCategories::class);
        $this->app->bind(ReservationDeadline::class, PolicyReservationDeadline::class);
        $this->app->bind(OrderPlacement::class, PlaceCheckoutOrder::class);
        $this->app->bind(ReplacementOrderPlacement::class, OpenReplacementOrder::class);
        $this->app->bind(CodProducts::class, EloquentCodProducts::class);
        $this->app->bind(CodDeliveryHistory::class, EloquentCodDeliveryHistory::class);
        $this->app->bind(ReturnableOrders::class, EloquentReturnableOrders::class);
        $this->app->bind(OpenReturns::class, EloquentOpenReturns::class);
        $this->app->bind(ReturnInspectionFacts::class, EloquentReturnInspectionFacts::class);
        $this->app->bind(ReturnRestocks::class, EloquentReturnRestocks::class);
        $this->app->bind(EvidenceScanner::class, function (): EvidenceScanner {
            if (config('services.evidence_scanner.driver') === 'clamav') {
                return $this->app->make(ClamAvEvidenceScanner::class);
            }
            if (config('services.evidence_scanner.driver') === 'mock' && $this->app->environment('local', 'testing')) {
                return $this->app->make(DevelopmentEvidenceScanner::class);
            }

            return $this->app->make(UnavailableEvidenceScanner::class);
        });
        // Katalog publik membaca tabel Catalog (Story 2.1/2.2/2.4 sudah tersedia).
        $this->app->bind(ProductCatalog::class, EloquentProductCatalog::class);
        $this->app->bind(SkuCatalog::class, EloquentSkuCatalog::class);
        $this->app->singleton(Settings::class, DatabaseSettings::class);
        $this->app->singleton(AuditLog::class, DatabaseAuditLog::class);
        $this->app->bind(StockReservations::class, StockReservationService::class);
        $this->app->singleton(PaymentGatewayPort::class, function (): MockPaymentGateway {
            $secret = config('payment.mock_webhook_secret');

            return new MockPaymentGateway(is_string($secret) ? $secret : null);
        });
        $this->app->bind(PaymentOrderLookup::class, EloquentPaymentOrderLookup::class);
        $this->app->bind(OrderPaymentLookup::class, EloquentOrderPaymentLookup::class);
        $this->app->bind(Refunds::class, RequestRefund::class);
        $this->app->singleton(TrackingPort::class, MockTrackingGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Listener modul Checkout tidak berada di app/Listeners, jadi didaftarkan eksplisit.
        Event::listen(Login::class, MergeGuestCartOnLogin::class);
        Queue::createPayloadUsing(RecordQueueJobFailure::attachReference(...));
        Event::listen(JobFailed::class, RecordQueueJobFailure::class);

        $this->configureDefaults();
        $this->configureRateLimiting();
        IdentityGates::register();
        Gate::define('publish-campaign', fn (User $user): bool => Gate::forUser($user)->allows(Permission::PromotionManage->value));
        Gate::policy(CustomerAddress::class, CustomerAddressPolicy::class);

        Event::listen(OrderPlaced::class, SendOrderPlacedEmail::class);
        Event::listen(OrderPlaced::class, CaptureOrderProfitSnapshot::class);
        Event::listen(OrderPlaced::class, CreateCodSettlementOnOrderPlaced::class);
        Event::listen(PaymentPaid::class, SendOrderPaidEmail::class);
        Event::listen(StockLow::class, SendStockLowAlert::class);
        Event::listen(PaymentPaid::class, ConfirmOrderOnPaymentPaid::class);
        Event::listen(PaymentExpired::class, ExpireOrderOnPaymentExpired::class);
        Event::listen(OrderCancelled::class, SendOrderCancelledEmail::class);
        Event::listen(Logout::class, RevokeAuthSessionOnLogout::class);
        Event::listen(TwoFactorAuthenticationConfirmed::class, RecordTwoFactorAuditLog::class);
        Event::listen(TwoFactorAuthenticationDisabled::class, RecordTwoFactorAuditLog::class);
        // Restock retur hanya untuk barang yang lolos inspeksi (BRULE-21).
        Event::listen(ReturnInspected::class, RestockInspectedReturn::class);
        Event::listen(ShipmentCreated::class, CommitCodStockOnShipmentCreated::class);
        Event::listen(ShipmentCreated::class, AttachReplacementOnShipment::class);
        Event::listen(ShipmentStatusChanged::class, UpdateOrderStatusOnShipmentStatusChanged::class);
        Event::listen(ShipmentStatusChanged::class, SendShipmentStatusNotification::class);
        Event::listen(ShipmentStatusChanged::class, OpenCodReconciliationOnDeliveryFailed::class);
    }

    /**
     * SEC-05: rate limit endpoint publik, kunci per user bila login dan per IP untuk guest.
     * Login tidak di sini: lockout SEC-01 ada di AuthenticateUserAction.
     */
    protected function configureRateLimiting(): void
    {
        $perMinute = fn (int $maxAttempts): Closure => fn (Request $request): Limit => Limit::perMinute($maxAttempts)
            ->by($request->user()?->id ?: $request->ip());

        RateLimiter::for('catalog-search', $perMinute(60));
        RateLimiter::for('voucher', $perMinute(10));
        RateLimiter::for('checkout', $perMinute(10));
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

        // SEC-04: URL yang dibangkitkan selalu HTTPS di production.
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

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
