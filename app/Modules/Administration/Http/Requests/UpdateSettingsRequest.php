<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Administration\Domain\SettingDefinition;
use App\Modules\Administration\Domain\SettingsSchema;
use App\Modules\Identity\Infrastructure\IdentityGates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

/**
 * Validasi halaman Settings owner (AC-15.1, AC-15.8).
 *
 * Key setting mengandung titik (mis. `cod.max_order_value`), sehingga setiap
 * nilai divalidasi pada validator terpisah dengan atribut `value`. Dengan cara
 * ini pesan error menempel pada key aslinya dan tidak dianggap sebagai array
 * bersarang.
 */
final class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(IdentityGates::OWNER_ONLY) === true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'values' => ['required', 'array'],
        ];
    }

    /**
     * Daftar setting berupa teks multi-baris dipecah menjadi array sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $values = $this->input('values');

        if (! is_array($values)) {
            return;
        }

        foreach (SettingsSchema::definitions() as $definition) {
            if ($definition->type !== SettingDefinition::TYPE_LIST) {
                continue;
            }

            if (! array_key_exists($definition->key, $values)) {
                continue;
            }

            if (is_string($values[$definition->key])) {
                $values[$definition->key] = $this->splitLines($values[$definition->key]);
            }
        }

        $this->merge(['values' => $values]);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (ValidatorInstance $validator): void {
                $values = $this->input('values');

                if (! is_array($values)) {
                    return;
                }

                $known = SettingsSchema::keys();

                foreach (array_keys($values) as $key) {
                    if (! is_string($key) || ! in_array($key, $known, true)) {
                        $validator->errors()->add('values', 'Terdapat pengaturan yang tidak dikenal.');

                        return;
                    }
                }

                foreach (SettingsSchema::definitions() as $definition) {
                    if (! array_key_exists($definition->key, $values)) {
                        $validator->errors()->add($definition->key, "{$definition->label} wajib diisi.");

                        continue;
                    }

                    $field = Validator::make(
                        ['value' => $values[$definition->key]],
                        SettingsSchema::rulesFor($definition),
                        SettingsSchema::messages(),
                        $this->attributesFor($definition),
                    );

                    foreach ($field->errors()->all() as $message) {
                        $validator->errors()->add($definition->key, $message);
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributesFor(SettingDefinition $definition): array
    {
        $attributes = ['value' => $definition->label];

        foreach ($definition->keys as $key) {
            $attributes['value.'.$key['key']] = $key['label'];
        }

        return $attributes;
    }

    /**
     * @return list<string>
     */
    private function splitLines(string $value): array
    {
        $lines = preg_split('/\R/', $value);

        if ($lines === false) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (string $line): string => trim($line), $lines),
            static fn (string $line): bool => $line !== '',
        ));
    }
}
