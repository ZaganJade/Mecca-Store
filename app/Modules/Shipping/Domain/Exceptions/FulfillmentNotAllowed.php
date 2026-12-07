<?php

namespace App\Modules\Shipping\Domain\Exceptions;

use DomainException;

final class FulfillmentNotAllowed extends DomainException
{
    public static function onlinePaymentNotPaid(string $orderNumber): self
    {
        return new self(
            sprintf('Pesanan online [%s] belum berstatus paid sehingga belum dapat diproses.', $orderNumber),
        );
    }

    public static function codPaymentBlocked(string $orderNumber, string $paymentStatus): self
    {
        return new self(
            sprintf('Pesanan COD [%s] tidak dapat diproses karena status pembayaran [%s].', $orderNumber, $paymentStatus),
        );
    }

    public static function shipmentMissing(string $orderNumber): self
    {
        return new self(
            sprintf('Label pengiriman untuk pesanan [%s] belum dibuat. Selesaikan langkah packing terlebih dahulu.', $orderNumber),
        );
    }

    public static function shippingAddressIncomplete(string $orderNumber): self
    {
        return new self(sprintf('Alamat pengiriman order [%s] belum lengkap; label tidak dibuat.', $orderNumber));
    }

    public static function codStockNotCommitted(string $orderNumber): self
    {
        return new self(sprintf('Stok pesanan COD [%s] belum berhasil di-commit; serah-terima ditahan.', $orderNumber));
    }
}
