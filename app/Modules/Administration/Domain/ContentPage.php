<?php

namespace App\Modules\Administration\Domain;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman konten toko (DAT-38): teks polos, tanpa HTML, supaya aman ditampilkan.
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $body
 * @property bool $is_published
 * @property int $sort_order
 * @property int|null $updated_by
 */
class ContentPage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    /**
     * @param  Builder<ContentPage>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
