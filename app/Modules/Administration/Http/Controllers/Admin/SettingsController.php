<?php

namespace App\Modules\Administration\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Actions\UpdateSettings;
use App\Modules\Administration\Domain\Setting;
use App\Modules\Administration\Domain\SettingDefinition;
use App\Modules\Administration\Domain\SettingsSchema;
use App\Modules\Administration\Http\Requests\UpdateSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman Settings owner (FR-042, UC-023, AC-15.1).
 *
 * Nilai seed PRD §12A adalah fixture pengembangan; owner dapat menggantinya
 * tanpa mengubah kode. Setiap perubahan dicatat di activity log (BRULE-26).
 */
class SettingsController extends Controller
{
    public function edit(): Response
    {
        $stored = Setting::query()
            ->get(['key', 'value'])
            ->mapWithKeys(fn (Setting $setting): array => [$setting->key => $setting->value])
            ->all();

        $groups = [];

        foreach (SettingsSchema::GROUPS as $groupKey => $label) {
            $fields = [];

            foreach (SettingsSchema::definitions() as $definition) {
                if ($definition->group !== $groupKey) {
                    continue;
                }

                $fields[] = $this->field($definition, $stored[$definition->key] ?? null);
            }

            $groups[] = ['key' => $groupKey, 'label' => $label, 'fields' => $fields];
        }

        return Inertia::render('admin/settings/index', [
            'groups' => $groups,
        ]);
    }

    public function update(UpdateSettingsRequest $request, UpdateSettings $settings): RedirectResponse
    {
        $changed = $settings->handle(
            (array) $request->input('values'),
            $request->user(),
            $request->ip(),
        );

        return to_route('admin.settings.index')->with(
            'status',
            $changed === []
                ? 'Tidak ada perubahan pengaturan.'
                : count($changed).' pengaturan diperbarui dan dicatat di activity log.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function field(SettingDefinition $definition, mixed $value): array
    {
        return [
            'key' => $definition->key,
            'label' => $definition->label,
            'type' => $definition->type,
            'unit' => $definition->unit,
            'help' => $definition->help,
            'min' => $definition->type === SettingDefinition::TYPE_BPS ? 0 : $definition->min,
            'max' => $definition->type === SettingDefinition::TYPE_BPS ? 10_000 : $definition->max,
            'keys' => $definition->keys,
            'value' => $value,
        ];
    }
}
