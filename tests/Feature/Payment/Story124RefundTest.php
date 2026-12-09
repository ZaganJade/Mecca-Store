<?php

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Order\Domain\Order;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Payment\Actions\RetryFailedRefund;
use App\Modules\Payment\Contracts\Data\ChargeResult;
use App\Modules\Payment\Contracts\Data\CreateChargeRequest;
use App\Modules\Payment\Contracts\Data\GatewayPaymentStatus;
use App\Modules\Payment\Contracts\Data\RefundRequest;
use App\Modules\Payment\Contracts\Data\RefundResult;
use App\Modules\Payment\Contracts\Data\RequestRefundCommand;
use App\Modules\Payment\Contracts\Data\WebhookEvent;
use App\Modules\Payment\Contracts\PaymentGatewayPort;
use App\Modules\Payment\Contracts\Refunds;
use App\Modules\Payment\Domain\Exceptions\InvalidRefundTransition;
use App\Modules\Payment\Domain\Exceptions\RefundApprovalRequired;
use App\Modules\Payment\Domain\Exceptions\RefundLimitExceeded;
use App\Modules\Payment\Domain\Payment;
use App\Modules\Payment\Domain\PaymentStatus;
use App\Modules\Payment\Domain\ReconciliationItem;
use App\Modules\Payment\Domain\Refund;
use App\Modules\Payment\Domain\RefundApproval;
use App\Modules\Payment\Domain\RefundApprovalStatus;
use App\Modules\Payment\Domain\RefundChannel;
use App\Modules\Payment\Domain\RefundStatus;
use App\Modules\Payment\Infrastructure\MockPaymentGateway;
use App\Support\ProviderException;
use Database\Seeders\SettingsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

// Story 12.4 — Refund Terkendali (AC-12.5, FR-037, FSD 5.3.3, BRULE-07, BRULE-26, BRULE-28, BRULE-29, AKS-04)

function makeRefundActor(UserRole $role): User
{
    $attributes = [
        'role' => $role,
        'email_verified_at' => now(),
    ];

    if ($role->isStaff()) {
        $attributes['two_factor_secret'] = encrypt('test-two-factor-secret');
        $attributes['two_factor_recovery_codes'] = encrypt(json_encode(['recovery-code-1']));
        $attributes['two_factor_confirmed_at'] = now();
    }

    return User::factory()->create($attributes);
}

function makePaymentForRefund(
    int $amount = 300_000,
    bool $cod = false,
    PaymentStatus $status = PaymentStatus::Paid,
): Payment {
    $order = $cod
        ? Order::factory()->cod()->create(['total' => $amount])
        : Order::factory()->status(OrderStatus::Confirmed)->create(['total' => $amount]);

    return Payment::query()->create([
        'order_id' => $order->id,
        'provider' => $cod ? 'cod' : 'mock',
        'method' => $cod ? 'cod' : 'va',
        'status' => $status,
        'amount' => $amount,
        'refunded_amount' => 0,
        'idempotency_key' => 'PAY-'.Str::upper(Str::random(10)),
        'provider_ref' => $cod ? null : 'MOCK-PAY-'.Str::upper(Str::random(10)),
        'paid_at' => $status->isPaidLike() ? now() : null,
    ]);
}

beforeEach(function () {
    $this->seed(SettingsSeeder::class);

    $gateway = app(PaymentGatewayPort::class);
    if ($gateway instanceof MockPaymentGateway) {
        $gateway->reset();
    }
});

it('processes partial and full refunds via gateway idempotently using return_number as key', function () {
    $admin = makeRefundActor(UserRole::Admin);
    $payment = makePaymentForRefund(300_000);
    $refunds = app(Refunds::class);

    $first = $refunds->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 120_000,
        idempotencyKey: 'RET-20261209-0001',
        reason: 'Retur sebagian item rusak',
        confirmed: true,
        actor: $admin,
        returnNumber: 'RET-20261209-0001',
    ));

    // Panggilan duplikat dengan idempotency_key sama tidak memotong kuota dua kali.
    $duplicate = $refunds->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 120_000,
        idempotencyKey: 'RET-20261209-0001',
        reason: 'Retur sebagian item rusak',
        confirmed: true,
        actor: $admin,
        returnNumber: 'RET-20261209-0001',
    ));

    $payment->refresh();

    expect($first->status)->toBe(RefundStatus::Succeeded->value)
        ->and($duplicate->id)->toBe($first->id)
        ->and(Refund::query()->where('payment_id', $payment->id)->count())->toBe(1)
        ->and($payment->status)->toBe(PaymentStatus::PartiallyRefunded)
        ->and($payment->refunded_amount)->toBe(120_000);

    $second = $refunds->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 180_000,
        idempotencyKey: 'RET-20261209-0002',
        reason: 'Retur sisa item pesanan',
        confirmed: true,
        actor: $admin,
        returnNumber: 'RET-20261209-0002',
    ));

    $payment->refresh();

    expect($second->status)->toBe(RefundStatus::Succeeded->value)
        ->and($payment->status)->toBe(PaymentStatus::Refunded)
        ->and($payment->refunded_amount)->toBe(300_000)
        ->and($payment->remainingEligibleRefundAmount())->toBe(0);

    expect(
        DB::table('activity_logs')
            ->where('object_type', 'refund')
            ->where('action', 'refund.succeeded')
            ->count()
    )->toBe(2);
});

it('guards total processing plus succeeded refunds against eligible paid amount', function () {
    $admin = makeRefundActor(UserRole::Admin);
    $payment = makePaymentForRefund(300_000);
    $refunds = app(Refunds::class);

    // 100.000 sudah succeeded
    $refunds->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 100_000,
        idempotencyKey: 'RET-PART-1',
        reason: 'Refund parsial pertama',
        confirmed: true,
        actor: $admin,
    ));

    // Simulasikan 150.000 sedang in-flight processing (concurrent request)
    Refund::query()->create([
        'refund_number' => 'RFD-INFLIGHT-001',
        'payment_id' => $payment->id,
        'idempotency_key' => 'RET-PART-INFLIGHT',
        'channel' => RefundChannel::Gateway,
        'provider' => 'mock',
        'status' => RefundStatus::Processing,
        'amount' => 150_000,
        'reason' => 'Refund concurrent sedang diproses',
        'attempt_count' => 1,
        'requested_by' => $admin->id,
    ]);

    // Sisa kuota hanya 50.000 => 50.001 wajib ditolak
    expect(fn () => $refunds->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 50_001,
        idempotencyKey: 'RET-PART-OVER',
        reason: 'Melebihi sisa kuota',
        confirmed: true,
        actor: $admin,
    )))->toThrow(RefundLimitExceeded::class);

    // Nominal tepat 50.000 diizinkan
    $exact = $refunds->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 50_000,
        idempotencyKey: 'RET-PART-EXACT',
        reason: 'Tepat sisa kuota',
        confirmed: true,
        actor: $admin,
    ));

    expect($exact->status)->toBe(RefundStatus::Succeeded->value)
        ->and($payment->fresh()->remainingEligibleRefundAmount())->toBe(0);

    // Pembayaran yang belum paid wajib ditolak
    $unpaid = makePaymentForRefund(200_000, false, PaymentStatus::Pending);

    expect(fn () => $refunds->request(new RequestRefundCommand(
        paymentId: $unpaid->id,
        amount: 50_000,
        idempotencyKey: 'RET-UNPAID-1',
        reason: 'Coba refund sebelum paid',
        confirmed: true,
        actor: $admin,
    )))->toThrow(RefundLimitExceeded::class);
});

it('calls payment gateway outside DB transaction, opens reconciliation on failure, and retries idempotently', function () {
    $admin = makeRefundActor(UserRole::Admin);
    $payment = makePaymentForRefund(250_000);

    $spyGateway = new class implements PaymentGatewayPort
    {
        /** @var list<RefundRequest> */
        public array $calls = [];

        /** @var list<int> */
        public array $transactionLevels = [];

        /** @var list<string|null> */
        public array $statusDuringCall = [];

        public function createCharge(CreateChargeRequest $request): ChargeResult
        {
            throw new RuntimeException('Not used in this test.');
        }

        public function verifyWebhook(string $rawBody, array $headers): WebhookEvent
        {
            throw new RuntimeException('Not used in this test.');
        }

        public function fetchStatus(string $providerRef): GatewayPaymentStatus
        {
            throw new RuntimeException('Not used in this test.');
        }

        public function refund(RefundRequest $request): RefundResult
        {
            $this->calls[] = $request;
            $this->transactionLevels[] = DB::transactionLevel();
            $this->statusDuringCall[] = DB::table('refunds')
                ->where('idempotency_key', $request->idempotencyKey)
                ->value('status');

            if (count($this->calls) === 1) {
                throw new ProviderException('gateway_timeout', true, 'Simulasi timeout gateway refund.');
            }

            return new RefundResult(
                providerRefundRef: 'EXT-REF-RETRY-001',
                status: 'succeeded',
            );
        }
    };

    $this->app->instance(PaymentGatewayPort::class, $spyGateway);

    $baselineTxLevel = DB::transactionLevel();
    $summary = app(Refunds::class)->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 250_000,
        idempotencyKey: 'RET-RETRY-001',
        reason: 'Retur penuh barang cacat',
        confirmed: true,
        actor: $admin,
        returnNumber: 'RET-RETRY-001',
    ));

    $refund = Refund::query()->findOrFail($summary->id);
    $reconciliation = ReconciliationItem::query()->findOrFail($refund->reconciliation_item_id);

    expect($summary->status)->toBe(RefundStatus::Failed->value)
        ->and($spyGateway->transactionLevels[0])->toBe($baselineTxLevel)
        ->and($spyGateway->statusDuringCall[0])->toBe(RefundStatus::Processing->value)
        ->and($reconciliation->reason)->toBe(ReconciliationItem::REASON_REFUND_FAILED)
        ->and($reconciliation->status)->toBe(ReconciliationItem::STATUS_OPEN)
        ->and($reconciliation->expected_amount)->toBe(250_000)
        ->and($payment->fresh()->refunded_amount)->toBe(0);

    // Retry via HTTP memakai idempotency_key yang sama
    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.retry', $refund), [
            'reason' => 'Retry setelah gateway pulih',
            'confirmed' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $refund->refresh();
    $reconciliation->refresh();
    $payment->refresh();

    expect($spyGateway->calls)->toHaveCount(2)
        ->and($spyGateway->calls[1]->idempotencyKey)->toBe('RET-RETRY-001')
        ->and($spyGateway->transactionLevels[1])->toBe($baselineTxLevel)
        ->and($refund->status)->toBe(RefundStatus::Succeeded)
        ->and($refund->attempt_count)->toBe(2)
        ->and($refund->provider_refund_ref)->toBe('EXT-REF-RETRY-001')
        ->and($reconciliation->status)->toBe(ReconciliationItem::STATUS_RESOLVED)
        ->and($reconciliation->resolved_by)->toBe($admin->id)
        ->and($payment->status)->toBe(PaymentStatus::Refunded)
        ->and($payment->refunded_amount)->toBe(250_000);

    // Retry terhadap refund yang sudah succeeded wajib ditolak (FSD 5.3.3)
    expect(fn () => app(RetryFailedRefund::class)->handle(
        refundId: $refund->id,
        reason: 'Coba retry ulang',
        confirmed: true,
        actor: $admin,
    ))->toThrow(InvalidRefundTransition::class);
});

it('handles mock gateway deterministic failure scenario ending in 01', function () {
    $admin = makeRefundActor(UserRole::Admin);
    $payment = makePaymentForRefund(200_000);

    $summary = app(Refunds::class)->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 100_001,
        idempotencyKey: 'RET-MOCK-FAIL-01',
        reason: 'Simulasi gagal mock gateway',
        confirmed: true,
        actor: $admin,
    ));

    expect($summary->status)->toBe(RefundStatus::Failed->value)
        ->and($summary->reconciliationItemId)->not->toBeNull();

    $reconciliation = ReconciliationItem::query()->find($summary->reconciliationItemId);
    expect($reconciliation?->reason)->toBe(ReconciliationItem::REASON_REFUND_FAILED)
        ->and($reconciliation?->status)->toBe(ReconciliationItem::STATUS_OPEN);
});

it('requires owner approval above refund.approval_threshold and enforces RBAC', function () {
    $admin = makeRefundActor(UserRole::Admin);
    $owner = makeRefundActor(UserRole::Owner);
    $threshold = (int) app(Settings::class)->get('refund.approval_threshold');

    $paymentAtLimit = makePaymentForRefund($threshold);
    $paymentAboveLimit = makePaymentForRefund($threshold + 200_000);

    // Tepat di ambang batas: Admin bisa langsung memproses
    $direct = app(Refunds::class)->request(new RequestRefundCommand(
        paymentId: $paymentAtLimit->id,
        amount: $threshold,
        idempotencyKey: 'RET-AT-THRESHOLD',
        reason: 'Refund tepat ambang batas',
        confirmed: true,
        actor: $admin,
    ));

    expect($direct->status)->toBe(RefundStatus::Succeeded->value)
        ->and(RefundApproval::query()->count())->toBe(0);

    // Di atas ambang batas: panggilan service langsung oleh Admin ditolak
    expect(fn () => app(Refunds::class)->request(new RequestRefundCommand(
        paymentId: $paymentAboveLimit->id,
        amount: $threshold + 100_000,
        idempotencyKey: 'RET-ABOVE-DIRECT',
        reason: 'Melebihi ambang tanpa approval',
        confirmed: true,
        actor: $admin,
    )))->toThrow(RefundApprovalRequired::class);

    // Di atas ambang batas via HTTP oleh Admin: masuk antrean RefundApproval pending
    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.store'), [
            'payment_id' => $paymentAboveLimit->id,
            'amount' => $threshold + 100_000,
            'idempotency_key' => 'RET-ABOVE-HTTP',
            'return_number' => 'RET-ABOVE-HTTP',
            'reason' => 'Retur pesanan bernilai besar',
            'confirmed' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $approval = RefundApproval::query()->where('idempotency_key', 'RET-ABOVE-HTTP')->firstOrFail();

    expect($approval->status)->toBe(RefundApprovalStatus::Pending)
        ->and($approval->threshold_snapshot)->toBe($threshold)
        ->and(Refund::query()->where('idempotency_key', 'RET-ABOVE-HTTP')->exists())->toBeFalse();

    // Admin non-owner dilarang memutuskan approval (403)
    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.approvals.decide', $approval), [
            'decision' => 'approve',
            'notes' => 'Coba approve sendiri',
            'confirmed' => true,
        ])
        ->assertForbidden();

    // Owner menyetujui approval => refund langsung diproses dan dicatat
    $this->actingAs($owner)
        ->post(route('admin.payments.refunds.approvals.decide', $approval), [
            'decision' => 'approve',
            'notes' => 'Disetujui Owner setelah verifikasi retur',
            'confirmed' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $approval->refresh();
    $refund = Refund::query()->where('idempotency_key', 'RET-ABOVE-HTTP')->firstOrFail();

    expect($approval->status)->toBe(RefundApprovalStatus::Approved)
        ->and($approval->decided_by)->toBe($owner->id)
        ->and($refund->status)->toBe(RefundStatus::Succeeded)
        ->and($refund->approved_by)->toBe($owner->id)
        ->and($paymentAboveLimit->fresh()->status)->toBe(PaymentStatus::PartiallyRefunded)
        ->and($paymentAboveLimit->fresh()->refunded_amount)->toBe($threshold + 100_000);

    // Owner juga dapat menolak pengajuan approval tanpa membuat refund
    $secondPayment = makePaymentForRefund($threshold + 150_000);
    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.store'), [
            'payment_id' => $secondPayment->id,
            'amount' => $threshold + 50_000,
            'idempotency_key' => 'RET-ABOVE-REJECT',
            'reason' => 'Pengajuan yang akan ditolak',
            'confirmed' => true,
        ])
        ->assertRedirect();

    $rejectTarget = RefundApproval::query()->where('idempotency_key', 'RET-ABOVE-REJECT')->firstOrFail();

    $this->actingAs($owner)
        ->post(route('admin.payments.refunds.approvals.decide', $rejectTarget), [
            'decision' => 'reject',
            'notes' => 'Nominal tidak sesuai bukti inspeksi',
            'confirmed' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($rejectTarget->fresh()->status)->toBe(RefundApprovalStatus::Rejected)
        ->and(Refund::query()->where('idempotency_key', 'RET-ABOVE-REJECT')->exists())->toBeFalse();
});

it('handles COD refunds via manual transfer without calling payment gateway', function () {
    $admin = makeRefundActor(UserRole::Admin);
    $codPayment = makePaymentForRefund(180_000, true, PaymentStatus::Paid);

    $forbidGateway = new class implements PaymentGatewayPort
    {
        public function createCharge(CreateChargeRequest $request): ChargeResult
        {
            throw new RuntimeException('Unexpected gateway call.');
        }

        public function verifyWebhook(string $rawBody, array $headers): WebhookEvent
        {
            throw new RuntimeException('Unexpected gateway call.');
        }

        public function fetchStatus(string $providerRef): GatewayPaymentStatus
        {
            throw new RuntimeException('Unexpected gateway call.');
        }

        public function refund(RefundRequest $request): RefundResult
        {
            throw new RuntimeException('Gateway tidak boleh dipanggil untuk refund COD manual.');
        }
    };

    $this->app->instance(PaymentGatewayPort::class, $forbidGateway);

    // 1. Buat refund manual COD (belum ada referensi transfer => status processing)
    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.store'), [
            'payment_id' => $codPayment->id,
            'amount' => 180_000,
            'idempotency_key' => 'RET-COD-001',
            'return_number' => 'RET-COD-001',
            'reason' => 'Refund COD transfer ke rekening pelanggan',
            'confirmed' => true,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder' => 'Siti Pelanggan',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $refund = Refund::query()->where('idempotency_key', 'RET-COD-001')->firstOrFail();

    expect($refund->channel)->toBe(RefundChannel::ManualTransfer)
        ->and($refund->status)->toBe(RefundStatus::Processing)
        ->and($refund->manual_transfer_details['bank_name'] ?? null)->toBe('BCA');

    // 2. Tandai transfer manual gagal => masuk rekonsiliasi
    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.fail-manual', $refund), [
            'reason' => 'Nomor rekening tujuan tidak aktif',
            'confirmed' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $refund->refresh();
    expect($refund->status)->toBe(RefundStatus::Failed)
        ->and($refund->reconciliation_item_id)->not->toBeNull();

    // 3. Retry kembali ke processing
    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.retry', $refund), [
            'reason' => 'Pelanggan memberikan rekening baru',
            'confirmed' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($refund->fresh()->status)->toBe(RefundStatus::Processing)
        ->and($refund->fresh()->attempt_count)->toBe(2);

    // 4. Konfirmasi transfer manual selesai
    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.complete-manual', $refund), [
            'manual_transfer_reference' => 'TRF-BCA-20261209-99',
            'notes' => 'Transfer berhasil via m-banking',
            'confirmed' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $refund->refresh();
    $codPayment->refresh();
    $reconciliation = ReconciliationItem::query()->findOrFail($refund->reconciliation_item_id);

    expect($refund->status)->toBe(RefundStatus::Succeeded)
        ->and($refund->manual_transfer_reference)->toBe('TRF-BCA-20261209-99')
        ->and($codPayment->status)->toBe(PaymentStatus::Refunded)
        ->and($codPayment->refunded_amount)->toBe(180_000)
        ->and($reconciliation->status)->toBe(ReconciliationItem::STATUS_RESOLVED);
});

it('requires reason and explicit confirmation before processing refund', function () {
    $admin = makeRefundActor(UserRole::Admin);
    $payment = makePaymentForRefund(150_000);

    $this->actingAs($admin)
        ->post(route('admin.payments.refunds.store'), [
            'payment_id' => $payment->id,
            'amount' => 50_000,
            'idempotency_key' => 'RET-NO-CONFIRM',
            'reason' => '',
            'confirmed' => false,
        ])
        ->assertSessionHasErrors(['reason', 'confirmed']);

    expect(Refund::query()->count())->toBe(0);
});

it('renders admin refunds page with Inertia props and restricts customer access', function () {
    $customer = makeRefundActor(UserRole::Customer);
    $admin = makeRefundActor(UserRole::Admin);
    $owner = makeRefundActor(UserRole::Owner);
    $threshold = (int) app(Settings::class)->get('refund.approval_threshold');

    $payment = makePaymentForRefund(220_000);
    app(Refunds::class)->request(new RequestRefundCommand(
        paymentId: $payment->id,
        amount: 100_000,
        idempotencyKey: 'RET-INERTIA-01',
        reason: 'Refund untuk verifikasi halaman',
        confirmed: true,
        actor: $admin,
        returnNumber: 'RET-INERTIA-01',
    ));

    $this->actingAs($customer)
        ->get(route('admin.payments.refunds.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.payments.refunds.index', ['status' => 'succeeded']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/payment/refunds')
            ->where('approvalThreshold', $threshold)
            ->where('canApprove', false)
            ->where('filters.status', 'succeeded')
            ->where('summary.succeeded', 1)
            ->has('refunds', 1)
            ->where('refunds.0.idempotency_key', 'RET-INERTIA-01')
        );

    $this->actingAs($owner)
        ->get(route('admin.payments.refunds.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/payment/refunds')
            ->where('canApprove', true)
            ->has('eligiblePayments', 1)
        );
});
