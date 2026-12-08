<?php

namespace App\Modules\Promotion\Http\Requests;

use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Promotion\Domain\VoucherRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && Gate::forUser($this->user())->allows(IdentityAbilities::ACCESS_ADMIN);

    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return VoucherRules::rules();
    }
}
