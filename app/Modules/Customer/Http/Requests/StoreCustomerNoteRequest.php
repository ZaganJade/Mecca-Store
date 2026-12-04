<?php

namespace App\Modules\Customer\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Catatan layanan pelanggan (FR-032). Order yang dirujuk harus milik pelanggan itu,
 * supaya catatan tidak menempel ke order orang lain.
 */
class StoreCustomerNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:1000'],
            'order_number' => ['nullable', 'string', 'max:40', 'exists:orders,order_number'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $orderNumber = $this->input('order_number');

                if (! is_string($orderNumber) || $orderNumber === '') {
                    return;
                }

                $customer = $this->route('customer');

                $belongsToCustomer = $customer instanceof User
                    && $customer->orders()->where('order_number', $orderNumber)->exists();

                if (! $belongsToCustomer) {
                    $validator->errors()->add(
                        'order_number',
                        'Order ini bukan milik pelanggan yang sedang dibuka.',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Catatan layanan tidak boleh kosong.',
            'note.max' => 'Catatan layanan maksimal 1000 karakter.',
            'order_number.exists' => 'Nomor order tidak ditemukan.',
        ];
    }
}
