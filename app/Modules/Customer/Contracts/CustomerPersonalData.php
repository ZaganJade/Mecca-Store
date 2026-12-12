<?php

namespace App\Modules\Customer\Contracts;

use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Customer\Domain\CustomerAddress;

/**
 * SEC-09: dipanggil Identity saat akun bertransaksi dianonimkan. Order sudah
 * menyimpan snapshot alamat, jadi alamat tersimpan tidak dibutuhkan lagi.
 */
final class CustomerPersonalData
{
    public function erase(int $userId): void
    {
        CustomerAddress::query()->where('user_id', $userId)->delete();

        AgentProfile::query()->where('user_id', $userId)->update([
            'business_name' => 'Agen terhapus',
            'phone' => '-',
            'city' => '-',
            'sales_channel' => null,
        ]);
    }
}
