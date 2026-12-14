<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fixture dev PRD §12A. BUKAN nilai produksi; Product Owner menggantinya lewat Settings.
 * Rupiah integer, persen dalam basis poin.
 */
class SettingsSeeder extends Seeder
{
    /**
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        return [
            'checkout.online_payment_expiry_minutes' => 60,
            'checkout.cod_confirm_expiry_hours' => 24,
            'inventory.low_stock_threshold' => 3,
            'inventory.variance_approval_qty' => 2,
            'inventory.variance_approval_value' => 200_000,
            // FIXTURE DEV — PRD §12A (bukan nilai produksi, bisa diganti owner via Settings).
            'cod.areas' => ['AREA-COD-1', 'AREA-COD-2'],
            'cod.max_order_value' => 1_500_000,
            'cod.max_failed_history' => 2,
            'cod.failed_window_days' => 90,
            'cod.settlement_tolerance' => 0,
            'shipping.origin_area' => 'AREA-ORIGIN',
            'shipping.couriers' => ['MOCK-REG', 'MOCK-EXPRESS'],
            'shipping.mock_rates' => [
                'same_area_per_kg' => 10_000,
                'other_area_per_kg' => 18_000,
                'express_multiplier_bps' => 15_000,
                'regular_etd_days' => '2–3',
                'express_etd_days' => '1',
            ],
            // Tautan lacak manual per kurir (UC-009 fallback); kurir mock tidak punya situs lacak, jadi kosong.
            'shipping.tracking_urls' => [],
            // FIXTURE DEV — contoh pemetaan kode pos → area tujuan (PRD §12A; ganti via Settings).
            'shipping.postal_code_areas' => ['00000' => 'AREA-ORIGIN', '60243' => 'AREA-COD-1'],
            'hpp.required_components' => ['bahan', 'aksesori', 'tenaga_kerja', 'packaging'],
            'pricing.floor_margin_retail_bps' => 3000,
            'pricing.floor_margin_agent_bps' => 1500,
            'agent.levels' => [
                ['code' => 'silver', 'label' => 'Silver', 'discount_bps' => 1500, 'min_order_qty' => 6, 'stock_visibility' => 'status'],
                ['code' => 'gold', 'label' => 'Gold', 'discount_bps' => 2500, 'min_order_qty' => 12, 'stock_visibility' => 'quantity'],
            ],
            'return.window_days' => 7,
            'return.min_photos' => 1,
            'refund.approval_threshold' => 500_000,
            'promo.max_vouchers' => ['item' => 1, 'free_shipping' => 1],
            'promo.default_per_user_limit' => 1,
            'security.lockout_attempts' => 5,
            'security.lockout_minutes' => 15,
            'security.reset_token_minutes' => 30,
            'security.totp_roles' => ['owner', 'admin'],

            'upload.max_mb' => 5,
            'upload.max_files' => 5,

            // FIXTURE DEV — masa berlaku berkas ekspor laporan (FR-041).
            'report.export_expiry_hours' => 24,
        ];
    }

    public function run(): void
    {
        $now = now();

        foreach (self::values() as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => json_encode($value),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
