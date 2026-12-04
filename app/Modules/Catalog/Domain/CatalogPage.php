<?php

namespace App\Modules\Catalog\Domain;

/**
 * Hasil halaman katalog yang sudah dipaginasi.
 */
final readonly class CatalogPage
{
    /**
     * @param  list<CatalogProduct>  $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {}

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / max(1, $this->perPage)));
    }

    public function hasPreviousPage(): bool
    {
        return $this->page > 1;
    }

    public function hasNextPage(): bool
    {
        return $this->page < $this->lastPage();
    }

    public function from(): ?int
    {
        if ($this->total === 0) {
            return null;
        }

        return (($this->page - 1) * $this->perPage) + 1;
    }

    public function to(): ?int
    {
        if ($this->total === 0) {
            return null;
        }

        return min($this->page * $this->perPage, $this->total);
    }
}
