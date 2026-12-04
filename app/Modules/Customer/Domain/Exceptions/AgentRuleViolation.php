<?php

namespace App\Modules\Customer\Domain\Exceptions;

use App\Modules\Customer\Domain\AgentStatus;
use DomainException;

final class AgentRuleViolation extends DomainException
{
    public static function transition(AgentStatus $from, AgentStatus $to): self
    {
        return new self(sprintf('Status agen tidak dapat diubah dari "%s" ke "%s".', $from->label(), $to->label()));
    }

    public static function ownerOnly(): self
    {
        return new self('Hanya owner yang dapat menetapkan status, level, dan aturan agen.');
    }

    public static function alreadyApplied(AgentStatus $status): self
    {
        return new self(sprintf('Pengajuan agen sudah ada dengan status "%s".', $status->label()));
    }

    public static function activationIncomplete(): self
    {
        return new self('Aktivasi agen wajib menyertakan level, minimum order, dan tanggal efektif.');
    }

    public static function unknownLevel(string $level): self
    {
        return new self(sprintf('Level agen "%s" tidak dikenal.', $level));
    }

    public static function reasonRequired(): self
    {
        return new self('Alasan wajib diisi untuk penolakan atau penangguhan.');
    }
}
