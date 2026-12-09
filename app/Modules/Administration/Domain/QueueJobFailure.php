<?php

namespace App\Modules\Administration\Domain;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $correlation_id
 * @property string $job_name
 * @property string $queue
 * @property string|null $object_type
 * @property int|null $object_id
 * @property int $attempts
 * @property string $error_type
 * @property CarbonImmutable $failed_at
 */
final class QueueJobFailure extends Model
{
    protected $primaryKey = 'correlation_id';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['object_id' => 'integer', 'attempts' => 'integer', 'failed_at' => 'immutable_datetime'];
    }
}
