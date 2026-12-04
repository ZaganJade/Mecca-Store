<?php

namespace App\Modules\Order\Domain\Exceptions;

use App\Modules\Order\Domain\ActorType;
use App\Modules\Order\Domain\OrderStatus;
use App\Modules\Order\Domain\OrderTransition;
use DomainException;

final class InvalidOrderTransition extends DomainException
{
    public static function notAllowedFrom(OrderTransition $transition, OrderStatus $current): self
    {
        return new self(sprintf(
            'Order berstatus "%s" tidak dapat menjalankan %s.',
            $current->label(),
            $transition->value,
        ));
    }

    public static function finalStatus(OrderStatus $current): self
    {
        return new self(sprintf(
            'Order berstatus "%s" sudah final dan tidak dapat diubah lagi.',
            $current->label(),
        ));
    }

    public static function actorNotAllowed(OrderTransition $transition, ActorType $actor): self
    {
        return new self(sprintf(
            'Peran %s tidak berwenang menjalankan %s.',
            $actor->value,
            $transition->value,
        ));
    }

    public static function customerAfterProcessing(): self
    {
        return new self('Pelanggan hanya dapat membatalkan order sebelum diproses.');
    }

    public static function reasonRequired(OrderTransition $transition): self
    {
        return new self(sprintf('Alasan wajib diisi untuk %s.', $transition->value));
    }

    public static function notACreation(OrderTransition $transition): self
    {
        return new self(sprintf('%s bukan transisi pembuatan order.', $transition->value));
    }

    public static function creationOnly(OrderTransition $transition): self
    {
        return new self(sprintf('%s hanya dipakai saat order dibuat.', $transition->value));
    }

    public static function afterShipped(): self
    {
        return new self('Order sudah dikirim. Gunakan pengajuan retur; pembatalan hanya bisa lewat pengecualian owner.');
    }

    public static function ownerExceptionOnly(): self
    {
        return new self('Pengecualian pembatalan setelah dikirim hanya dapat diberikan owner.');
    }
}
