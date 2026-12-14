<?php

namespace App\Modules\Administration\Domain;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Metadata integrasi provider (DAT-37). Tidak ada kolom untuk nilai secret.
 *
 * @property int $id
 * @property string $provider
 * @property string $environment
 * @property string|null $secret_ref
 * @property string|null $secret_hint
 * @property Carbon|null $rotated_at
 * @property int|null $updated_by
 */
class IntegrationConfig extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rotated_at' => 'datetime'];
    }
}
