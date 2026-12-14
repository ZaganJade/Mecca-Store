<?php

namespace App\Modules\Administration\Domain;

use Closure;

/**
 * Daftar setting PRD §12A yang dapat dikelola owner lewat halaman Settings
 * (FR-042, UC-023, AC-15.1).
 *
 * Semua nilai seed adalah fixture pengembangan; halaman ini tidak menetapkan
 * nilai produksi. `agent.levels` tidak ada di sini karena aturan level agen
 * dikelola di halaman Level Agen (Story 11.4) dan tabel `agent_levels`.
 */
final class SettingsSchema
{
    /**
     * @var array<string, string>
     */
    public const GROUPS = [
        'checkout' => 'Checkout dan reservasi',
        'inventory' => 'Inventory dan opname',
        'cod' => 'COD',
        'shipping' => 'Pengiriman',
        'hpp' => 'HPP',
        'pricing' => 'Margin',
        'return' => 'Retur',
        'refund' => 'Refund',
        'promo' => 'Promo dan voucher',
        'security' => 'Keamanan',
        'upload' => 'Upload media',
        'report' => 'Laporan',
    ];

    /**
     * @return list<SettingDefinition>
     */
    public static function definitions(): array
    {
        $definitions = [
            new SettingDefinition('checkout.online_payment_expiry_minutes', 'checkout', 'Batas bayar online', SettingDefinition::TYPE_INT, 'menit', 'Reservasi dan tagihan online kedaluwarsa setelah durasi ini.', 1, 10_080),
            new SettingDefinition('checkout.cod_confirm_expiry_hours', 'checkout', 'Batas konfirmasi COD', SettingDefinition::TYPE_INT, 'jam', 'COD yang belum dikonfirmasi admin dilepas setelah durasi ini.', 1, 720),

            new SettingDefinition('inventory.low_stock_threshold', 'inventory', 'Ambang stok menipis', SettingDefinition::TYPE_INT, 'pcs per SKU', 'Sisa stok di bawah atau sama dengan nilai ini ditandai menipis.', 0, 100_000),
            new SettingDefinition('inventory.variance_approval_qty', 'inventory', 'Variance opname butuh approval', SettingDefinition::TYPE_INT, 'pcs per SKU', 'Selisih opname di atas nilai ini memerlukan approval.', 0, 100_000),
            new SettingDefinition('inventory.variance_approval_value', 'inventory', 'Nilai variance opname butuh approval', SettingDefinition::TYPE_MONEY, 'Rp', 'Selisih nilai opname di atas nilai ini memerlukan approval.', 0, 1_000_000_000),

            new SettingDefinition('cod.areas', 'cod', 'Area COD', SettingDefinition::TYPE_LIST, null, 'Satu kode area per baris. Area di luar daftar tidak menampilkan COD.', 0, 0),
            new SettingDefinition('cod.max_order_value', 'cod', 'Nilai order maksimum COD', SettingDefinition::TYPE_MONEY, 'Rp', 'Order melebihi nilai ini tidak bisa memakai COD.', 0, 1_000_000_000),
            new SettingDefinition('cod.max_failed_history', 'cod', 'Maksimum riwayat COD gagal', SettingDefinition::TYPE_INT, 'order', 'Jumlah COD gagal dalam jendela waktu yang menonaktifkan COD pelanggan.', 0, 1_000),
            new SettingDefinition('cod.failed_window_days', 'cod', 'Jendela riwayat COD gagal', SettingDefinition::TYPE_INT, 'hari', 'Rentang hari yang dihitung untuk riwayat COD gagal.', 1, 3_650),
            new SettingDefinition('cod.settlement_tolerance', 'cod', 'Toleransi selisih setoran', SettingDefinition::TYPE_MONEY, 'Rp', 'Selisih setoran di atas nilai ini dianggap discrepancy.', 0, 1_000_000_000),

            new SettingDefinition('shipping.origin_area', 'shipping', 'Kode area asal', SettingDefinition::TYPE_TEXT, null, 'Kode area gudang asal untuk perhitungan ongkir.', 0, 0),
            new SettingDefinition('shipping.couriers', 'shipping', 'Kurir aktif', SettingDefinition::TYPE_LIST, null, 'Satu kode kurir per baris. Driver mock membaca daftar ini.', 0, 0),
            new SettingDefinition('shipping.mock_rates', 'shipping', 'Tarif mock (JSON)', SettingDefinition::TYPE_JSON, null, 'Objek JSON tarif driver mock: same_area_per_kg, other_area_per_kg, express_multiplier_bps, regular_etd_days, express_etd_days.', 0, 0),
            new SettingDefinition('shipping.tracking_urls', 'shipping', 'Tautan lacak manual (JSON)', SettingDefinition::TYPE_JSON, null, 'Objek JSON kode kurir → URL lacak resmi (https) dengan {awb}. Ditampilkan ke pelanggan sebagai fallback bila status API kurir tidak tersedia.', 0, 0),
            new SettingDefinition('shipping.postal_code_areas', 'shipping', 'Pemetaan kode pos ke area (JSON)', SettingDefinition::TYPE_JSON, null, 'Objek JSON contoh: {"60243": "AREA-COD-1"}. Hanya untuk fixture pemetaan area.', 0, 0),

            new SettingDefinition('hpp.required_components', 'hpp', 'Komponen HPP wajib', SettingDefinition::TYPE_LIST, null, 'Satu komponen per baris. HPP tanpa salah satu komponen ditandai incomplete.', 0, 0),

            new SettingDefinition('pricing.floor_margin_retail_bps', 'pricing', 'Floor margin retail', SettingDefinition::TYPE_BPS, 'bps', '100 bps = 1%. Contoh 3000 = 30%.', 0, 10_000),
            new SettingDefinition('pricing.floor_margin_agent_bps', 'pricing', 'Floor margin agen', SettingDefinition::TYPE_BPS, 'bps', '100 bps = 1%. Contoh 1500 = 15%.', 0, 10_000),

            new SettingDefinition('return.window_days', 'return', 'Jendela pengajuan retur', SettingDefinition::TYPE_INT, 'hari', 'Batas hari sejak order diterima untuk mengajukan retur.', 1, 365),
            new SettingDefinition('return.min_photos', 'return', 'Minimum foto bukti retur', SettingDefinition::TYPE_INT, 'foto', 'Jumlah foto minimum saat mengajukan retur.', 0, 20),

            new SettingDefinition('refund.approval_threshold', 'refund', 'Ambang refund butuh approval', SettingDefinition::TYPE_MONEY, 'Rp', 'Refund di atas nilai ini memerlukan approval owner.', 0, 1_000_000_000),

            new SettingDefinition('promo.max_vouchers', 'promo', 'Jumlah voucher per order', SettingDefinition::TYPE_KEYED_INT, null, 'Batas stacking voucher per jenis. 0 berarti jenis tersebut tidak bisa dipakai.', 0, 100, [
                ['key' => 'item', 'label' => 'Voucher diskon item'],
                ['key' => 'free_shipping', 'label' => 'Voucher subsidi ongkir'],
            ]),
            new SettingDefinition('promo.default_per_user_limit', 'promo', 'Limit voucher default per pengguna', SettingDefinition::TYPE_INT, 'pemakaian', 'Dipakai bila voucher tidak menetapkan limit per pengguna.', 1, 1_000),

            new SettingDefinition('security.lockout_attempts', 'security', 'Percobaan login sebelum lockout', SettingDefinition::TYPE_INT, 'kali', 'Jumlah percobaan gagal sebelum akun dikunci sementara.', 1, 100),
            new SettingDefinition('security.lockout_minutes', 'security', 'Durasi lockout login', SettingDefinition::TYPE_INT, 'menit', 'Lama akun terkunci setelah melewati batas percobaan.', 1, 1_440),
            new SettingDefinition('security.reset_token_minutes', 'security', 'Masa berlaku token reset password', SettingDefinition::TYPE_INT, 'menit', 'Token reset password kedaluwarsa setelah durasi ini.', 1, 1_440),
            new SettingDefinition('security.totp_roles', 'security', 'Peran wajib TOTP', SettingDefinition::TYPE_LIST, null, 'Satu peran per baris (mis. owner, admin).', 0, 0),

            new SettingDefinition('upload.max_mb', 'upload', 'Ukuran maksimum berkas', SettingDefinition::TYPE_INT, 'MB', 'Batas ukuran per berkas media produk.', 1, 100),
            new SettingDefinition('upload.max_files', 'upload', 'Jumlah maksimum berkas', SettingDefinition::TYPE_INT, 'berkas', 'Batas jumlah media per produk.', 1, 50),

            new SettingDefinition('report.export_expiry_hours', 'report', 'Masa berlaku berkas ekspor', SettingDefinition::TYPE_INT, 'jam', 'Berkas CSV laporan dihapus setelah durasi ini.', 1, 720),
        ];

        return $definitions;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_map(
            static fn (SettingDefinition $definition): string => $definition->key,
            self::definitions(),
        );
    }

    public static function find(string $key): ?SettingDefinition
    {
        foreach (self::definitions() as $definition) {
            if ($definition->key === $key) {
                return $definition;
            }
        }

        return null;
    }

    /**
     * Aturan validasi untuk atribut `value` pada satu definisi.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rulesFor(SettingDefinition $definition): array
    {
        return match ($definition->type) {
            SettingDefinition::TYPE_INT, SettingDefinition::TYPE_MONEY => [
                'value' => ['required', 'integer', 'min:'.$definition->min, 'max:'.$definition->max],
            ],
            SettingDefinition::TYPE_BPS => [
                'value' => ['required', 'integer', 'min:0', 'max:10000'],
            ],
            SettingDefinition::TYPE_TEXT => [
                'value' => ['required', 'string', 'max:100'],
            ],
            SettingDefinition::TYPE_LIST => [
                'value' => ['required', 'array', 'max:50'],
                'value.*' => ['required', 'string', 'max:100'],
            ],
            SettingDefinition::TYPE_KEYED_INT => self::keyedIntRules($definition),
            SettingDefinition::TYPE_JSON => [
                'value' => ['bail', 'required', 'string', 'json', self::jsonArrayRule()],
            ],
            default => throw new \LogicException("Tipe setting tidak dikenal: {$definition->type}"),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'string' => ':attribute harus berupa teks.',
            'array' => ':attribute harus berupa daftar atau objek.',
            'json' => ':attribute harus berupa JSON yang valid.',
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private static function keyedIntRules(SettingDefinition $definition): array
    {
        $rules = [
            'value' => ['required', 'array', 'array:'.implode(',', array_map(
                static fn (array $key): string => $key['key'],
                $definition->keys,
            ))],
        ];

        foreach ($definition->keys as $key) {
            $rules['value.'.$key['key']] = ['required', 'integer', 'min:'.$definition->min, 'max:'.$definition->max];
        }

        return $rules;
    }

    private static function jsonArrayRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_array(json_decode((string) $value, true))) {
                $fail(':attribute harus berupa objek atau daftar JSON.');
            }
        };
    }
}
