<?php

namespace App\Modules\Identity\Contracts;

/**
 * Fungsi operasional yang dapat diberikan owner ke role admin (FR-003, AC-15.2).
 *
 * Nilai = nama Gate ability. Role, secret, settings, pricing, dan activity log
 * sengaja tidak ada di sini: tetap `owner-only` (FSD 2.4).
 */
enum Permission: string
{
    case CatalogManage = 'catalog.manage';
    case InventoryManage = 'inventory.manage';
    case OrderManage = 'order.manage';
    case PaymentManage = 'payment.manage';
    case FulfillmentManage = 'fulfillment.manage';
    case PromotionManage = 'promotion.manage';
    case CustomerManage = 'customer.manage';
    case AnalyticsView = 'analytics.view';

    public function label(): string
    {
        return match ($this) {
            self::CatalogManage => 'Produk dan kategori',
            self::InventoryManage => 'Stok, movement, dan opname',
            self::OrderManage => 'Order dan retur',
            self::PaymentManage => 'Payment dan settlement COD',
            self::FulfillmentManage => 'Fulfillment dan pengiriman',
            self::PromotionManage => 'Voucher dan campaign',
            self::CustomerManage => 'Pelanggan dan agen',
            self::AnalyticsView => 'Dashboard dan ekspor laporan',
        };
    }
}
