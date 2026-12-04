<?php

use App\Models\User;
use App\Modules\Catalog\Domain\ProductVariant;
use App\Modules\Return\Actions\AttachReplacementReferences;
use App\Modules\Return\Actions\CreateReturnReplacement;
use App\Modules\Return\Domain\ReplacementStatus;
use App\Modules\Return\Domain\ReturnReplacement;
use Illuminate\Support\Facades\DB;

// Story 12.5 — Replacement (AC-12.6, BRULE-22, FR-037)

it('AC-12.6 replacement memiliki nomor sendiri dan referensi retur asal', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $replacement = app(CreateReturnReplacement::class)->handle(
        actor: $admin,
        returnId: 501,
        returnNumber: 'RET-2026-0501',
        originOrderNumber: 'ORD-2026-0001',
        productVariantId: $variant->id,
        quantity: 1,
        notes: 'Salah ukuran',
    );

    expect($replacement->replacement_number)->toStartWith('RPL-')
        ->and($replacement->return_id)->toBe(501)
        ->and($replacement->return_number)->toBe('RET-2026-0501')
        ->and($replacement->origin_order_number)->toBe('ORD-2026-0001')
        ->and($replacement->status)->toBe(ReplacementStatus::Requested)
        // Nomor replacement tidak sama dengan nomor retur asal.
        ->and($replacement->replacement_number)->not->toBe($replacement->return_number);
});

it('AC-12.6 replacement menyimpan order, shipment, dan movement sendiri', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $replacement = app(CreateReturnReplacement::class)->handle(
        actor: $admin,
        returnId: 502,
        returnNumber: 'RET-2026-0502',
        originOrderNumber: 'ORD-2026-0002',
        productVariantId: $variant->id,
    );

    expect($replacement->hasCompleteReferences())->toBeFalse();

    $replacement = app(AttachReplacementReferences::class)->handle($admin, $replacement, [
        'order' => 'ORD-2026-0902',
        'shipment' => 'SHP-2026-0902',
        'movement' => 'replacement:502',
    ]);

    expect($replacement->hasCompleteReferences())->toBeTrue()
        ->and($replacement->replacement_order_number)->toBe('ORD-2026-0902')
        ->and($replacement->replacement_shipment_number)->toBe('SHP-2026-0902')
        ->and($replacement->movement_reference)->toBe('replacement:502')
        // Order pengganti bukan order asal (BRULE-22).
        ->and($replacement->replacement_order_number)->not->toBe($replacement->origin_order_number);
});

it('AC-12.6 menolak order pengganti yang sama dengan order asal', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $replacement = app(CreateReturnReplacement::class)->handle(
        actor: $admin,
        returnId: 503,
        returnNumber: 'RET-2026-0503',
        originOrderNumber: 'ORD-2026-0003',
        productVariantId: $variant->id,
    );

    expect(fn () => app(AttachReplacementReferences::class)->handle($admin, $replacement, [
        'order' => 'ORD-2026-0003',
        'shipment' => 'SHP-2026-0903',
        'movement' => 'replacement:503',
    ]))->toThrow(DomainException::class, 'Order pengganti tidak boleh sama dengan order asal.');
});

it('AC-12.6 replacement baru bisa dikirim setelah referensi lengkap', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $replacement = app(CreateReturnReplacement::class)->handle(
        actor: $admin,
        returnId: 504,
        returnNumber: 'RET-2026-0504',
        originOrderNumber: 'ORD-2026-0004',
        productVariantId: $variant->id,
    );

    $action = app(AttachReplacementReferences::class);

    // Approved tanpa referensi → belum boleh shipped.
    $replacement = $action->transition($admin, $replacement, ReplacementStatus::Approved);

    expect(fn () => $action->transition($admin, $replacement, ReplacementStatus::Shipped))
        ->toThrow(DomainException::class, 'Lengkapi referensi order, shipment, dan movement');

    $replacement = $action->handle($admin, $replacement, [
        'order' => 'ORD-2026-0904',
        'shipment' => 'SHP-2026-0904',
        'movement' => 'replacement:504',
    ]);

    $replacement = $action->transition($admin, $replacement, ReplacementStatus::Shipped);

    expect($replacement->status)->toBe(ReplacementStatus::Shipped);
});

it('AC-12.6 transisi status replacement mengikuti matriks', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    $replacement = app(CreateReturnReplacement::class)->handle(
        actor: $admin,
        returnId: 505,
        returnNumber: 'RET-2026-0505',
        originOrderNumber: 'ORD-2026-0005',
        productVariantId: $variant->id,
    );

    $action = app(AttachReplacementReferences::class);

    expect(fn () => $action->transition($admin, $replacement, ReplacementStatus::Completed))
        ->toThrow(DomainException::class);
});

it('AC-12.6 pembuatan replacement tercatat di activity log', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    app(CreateReturnReplacement::class)->handle(
        actor: $admin,
        returnId: 506,
        returnNumber: 'RET-2026-0506',
        originOrderNumber: 'ORD-2026-0006',
        productVariantId: $variant->id,
    );

    $log = DB::table('activity_logs')
        ->where('action', 'return.replacement_requested')
        ->where('object_id', '506')
        ->first();

    expect($log)->not->toBeNull();
});

it('AC-12.6 menolak jumlah pengganti nol', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();

    expect(fn () => app(CreateReturnReplacement::class)->handle(
        actor: $admin,
        returnId: 507,
        returnNumber: 'RET-2026-0507',
        originOrderNumber: 'ORD-2026-0007',
        productVariantId: $variant->id,
        quantity: 0,
    ))->toThrow(DomainException::class);

    expect(ReturnReplacement::query()->count())->toBe(0);
});

it('AC-12.6 nomor replacement teralokasi tanpa menduplikasi urutan', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $action = app(CreateReturnReplacement::class);

    $first = $action->handle($admin, 601, 'RET-601', 'ORD-601', $variant->id);
    $second = $action->handle($admin, 602, 'RET-602', 'ORD-602', $variant->id);

    expect($first->replacement_number)->toEndWith('-0001')
        ->and($second->replacement_number)->toEndWith('-0002')
        ->and($second->replacement_number)->not->toBe($first->replacement_number);
});

it('AC-12.6 referensi kosong tidak memungkinkan pengiriman dan tidak dapat diubah setelah dikirim', function () {
    $admin = User::factory()->admin()->create();
    $variant = ProductVariant::factory()->create();
    $replacement = app(CreateReturnReplacement::class)->handle($admin, 603, 'RET-603', 'ORD-603', $variant->id);
    $action = app(AttachReplacementReferences::class);

    $replacement = $action->transition($admin, $replacement, ReplacementStatus::Approved);
    $replacement = $action->handle($admin, $replacement, [
        'order' => 'ORD-NEW-603',
        'shipment' => ' ',
        'movement' => 'movement-603',
    ]);

    expect(fn () => $action->transition($admin, $replacement, ReplacementStatus::Shipped))
        ->toThrow(DomainException::class);

    $replacement = $action->handle($admin, $replacement, ['shipment' => 'SHP-603']);
    $replacement = $action->transition($admin, $replacement, ReplacementStatus::Shipped);

    expect(fn () => $action->handle($admin, $replacement, ['shipment' => 'SHP-OVERRIDE']))
        ->toThrow(DomainException::class);
});
