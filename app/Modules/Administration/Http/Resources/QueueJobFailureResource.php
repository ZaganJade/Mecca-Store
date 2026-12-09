<?php

namespace App\Modules\Administration\Http\Resources;

use App\Modules\Administration\Domain\QueueJobFailure;
use App\Support\JakartaTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QueueJobFailure */
final class QueueJobFailureResource extends JsonResource
{
    /** @return array<string, int|string|null> */
    public function toArray(Request $request): array
    {
        return [
            'correlation_id' => $this->correlation_id,
            'job_name' => $this->job_name,
            'queue' => $this->queue,
            'object_type' => $this->object_type,
            'object_id' => $this->object_id === null ? null : (string) $this->object_id,
            'attempts' => $this->attempts,
            'error_type' => $this->error_type,
            'failed_at' => JakartaTime::format($this->failed_at),
        ];
    }
}
