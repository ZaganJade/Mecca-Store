<?php

namespace App\Modules\Promotion\Domain;

use Illuminate\Validation\Rule;

/**
 * Aturan validasi voucher yang dipakai bersama oleh FormRequest dan action,
 * sehingga pemanggil service langsung tetap divalidasi server-side (AD-5).
 */
final class VoucherRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(?Voucher $ignore = null, bool $includeCode = true): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(VoucherType::class)],
            'value' => ['required', 'integer', 'min:1'],
            'min_spend' => ['required', 'integer', 'min:0'],
            'total_quota' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'per_user_quota' => ['nullable', 'integer', 'min:1', 'max:4294967295', 'lte:total_quota'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
            'targets' => ['nullable', 'array'],
            'targets.*.target_type' => ['required', Rule::enum(VoucherTargetType::class)],
            'targets.*.target_id' => ['required', 'integer', 'min:1'],
        ];

        if ($includeCode) {
            $rules = [
                'code' => [
                    'required',
                    'string',
                    'max:40',
                    'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]{2,39}\z/',
                    Rule::unique('vouchers', 'code')->ignore($ignore?->id),
                ],
                ...$rules,
            ];
        }

        return $rules;
    }
}
