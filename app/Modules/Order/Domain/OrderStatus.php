<?php

namespace App\Modules\Order\Domain;

/**
 * Status order sesuai FSD 5.3.1.
 *
 * Sengaja tidak ada status pre-order atau Purchase Order (AC-16, AC-7.9).
 */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case OnHold = 'on_hold';
    case Processing = 'processing';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case DeliveryFailed = 'delivery_failed';
    case ReturningToSender = 'returning_to_sender';
    case ReturnedToSender = 'returned_to_sender';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu pembayaran',
            self::Confirmed => 'Dikonfirmasi',
            self::OnHold => 'Ditahan',
            self::Processing => 'Diproses',
            self::Packed => 'Dikemas',
            self::Shipped => 'Dikirim',
            self::Delivered => 'Terkirim',
            self::Completed => 'Selesai',
            self::DeliveryFailed => 'Gagal kirim',
            self::ReturningToSender => 'Kembali ke toko',
            self::ReturnedToSender => 'Diterima kembali',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::ReturnedToSender,
            self::Cancelled,
            self::Expired,
        ], true);
    }

    /**
     * Status setelah barang diserahkan ke kurir yang belum final. Pembatalan di
     * sini dilarang matriks dan hanya lewat pengecualian owner (BRULE-08).
     */
    public function isAfterShipped(): bool
    {
        return in_array($this, [
            self::Shipped,
            self::Delivered,
            self::DeliveryFailed,
            self::ReturningToSender,
        ], true);
    }
}
