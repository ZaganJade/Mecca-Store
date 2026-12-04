<?php

namespace App\Modules\Catalog\Domain;

/**
 * Urutan daftar katalog publik (FR-007).
 *
 * Nilai ini bukan status transaksi FSD 5.3; hanya pilihan urutan tampilan.
 */
enum CatalogSort: string
{
    case Newest = 'newest';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case NameAsc = 'name_asc';
    case NameDesc = 'name_desc';

    public function label(): string
    {
        return match ($this) {
            self::Newest => 'Terbaru',
            self::PriceAsc => 'Harga terendah',
            self::PriceDesc => 'Harga tertinggi',
            self::NameAsc => 'Nama A–Z',
            self::NameDesc => 'Nama Z–A',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $sort): string => $sort->value, self::cases());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $sort): array => [
                'value' => $sort->value,
                'label' => $sort->label(),
            ],
            self::cases(),
        );
    }
}
