<?php

namespace App\Modules\Administration\Domain;

/**
 * Definisi satu setting PRD §12A yang dapat dikelola owner (FR-042, UC-023).
 *
 * Tipe nilai disimpan sebagai string; uang selalu rupiah integer (AD-10) dan
 * persen selalu basis poin integer (100 bps = 1%).
 */
final readonly class SettingDefinition
{
    public const TYPE_INT = 'int';

    public const TYPE_MONEY = 'money';

    public const TYPE_BPS = 'bps';

    public const TYPE_TEXT = 'text';

    public const TYPE_LIST = 'list';

    public const TYPE_KEYED_INT = 'keyed_int';

    public const TYPE_JSON = 'json';

    /**
     * @param  list<array{key: string, label: string}>  $keys  untuk tipe keyed_int
     */
    public function __construct(
        public string $key,
        public string $group,
        public string $label,
        public string $type,
        public ?string $unit = null,
        public ?string $help = null,
        public int $min = 0,
        public int $max = 1_000_000_000,
        public array $keys = [],
    ) {}

    /**
     * Ubah nilai dari form menjadi bentuk yang disimpan di tabel settings.
     */
    public function normalize(mixed $value): mixed
    {
        return match ($this->type) {
            self::TYPE_INT, self::TYPE_MONEY, self::TYPE_BPS => (int) $value,
            self::TYPE_TEXT => trim((string) $value),
            self::TYPE_LIST => array_values(array_map(
                static fn (mixed $item): string => trim((string) $item),
                (array) $value,
            )),
            self::TYPE_KEYED_INT => $this->normalizeKeyedInt($value),
            // Tetap string saat validasi JSON; didekode menjadi array untuk disimpan.
            self::TYPE_JSON => is_string($value) ? json_decode($value, true) : $value,
            default => throw new \InvalidArgumentException("Tipe setting tidak dikenal: {$this->type}"),
        };
    }

    /**
     * @return array<string, int>
     */
    private function normalizeKeyedInt(mixed $value): array
    {
        $input = is_array($value) ? $value : [];
        $normalized = [];

        foreach ($this->keys as $key) {
            $normalized[$key['key']] = (int) ($input[$key['key']] ?? 0);
        }

        return $normalized;
    }
}
