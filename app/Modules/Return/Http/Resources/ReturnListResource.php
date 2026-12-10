<?php

namespace App\Modules\Return\Http\Resources;

use App\Modules\Return\Domain\ReturnCase;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ReturnCase */
class ReturnListResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'return_number' => $this->return_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
        ];
    }
}
