<?php

namespace App\Modules\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductMediaRequest extends FormRequest
{
    /**
     * Permission admin dipasang bersama story 1.3 (Gate/Policy, AD-5).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Batas 5 MB mengikuti fixture PRD §12A `upload.max_mb`.
     * Ganti ke Settings::get('upload.max_mb') setelah story 18.2 tersedia (AD-13/AD-14).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'alt_text' => ['nullable', 'string', 'max:160'],
        ];
    }
}
