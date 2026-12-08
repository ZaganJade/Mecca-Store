<?php

namespace App\Modules\Promotion\Http\Requests;

use App\Modules\Identity\Contracts\IdentityAbilities;
use App\Modules\Promotion\Domain\Voucher;
use App\Modules\Promotion\Domain\VoucherRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && Gate::forUser($this->user())->allows(IdentityAbilities::ACCESS_ADMIN);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $voucher = $this->route('voucher');

        return VoucherRules::rules(
            $voucher instanceof Voucher ? $voucher : null,
            includeCode: false,
        );
    }
}
