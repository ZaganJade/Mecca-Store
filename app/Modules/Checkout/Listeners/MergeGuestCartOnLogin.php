<?php

namespace App\Modules\Checkout\Listeners;

use App\Modules\Checkout\Actions\MergeGuestCartIntoAccount;
use App\Modules\Checkout\Actions\ResolveCurrentCart;
use Illuminate\Auth\Events\Login;

/**
 * Menghubungkan cart tamu ke akun ketika pengguna login (AC-3.6).
 *
 * Listener sengaja sinkron: penggabungan cart menentukan konsistensi data
 * sesi berikutnya, bukan efek sekunder yang boleh tertunda (AD-12).
 */
final class MergeGuestCartOnLogin
{
    public function __construct(private readonly MergeGuestCartIntoAccount $merge) {}

    public function handle(Login $event): void
    {

        // Identitas berganti: draft checkout tamu tidak dipakai ulang oleh akun (AC-5.1).
        session()->forget(['checkout.draft', 'checkout.selection', 'checkout.review', 'checkout.token']);
        $token = session(ResolveCurrentCart::SESSION_KEY);

        if (! is_string($token) || $token === '') {
            return;
        }

        $this->merge->handle((int) $event->user->getAuthIdentifier(), $token);

        session()->forget(ResolveCurrentCart::SESSION_KEY);
    }
}
