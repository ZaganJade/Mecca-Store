<?php

namespace App\Modules\Inventory\Domain;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\StockOpnameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Dokumen stock opname (FR-024). Variance dihitung ulang oleh job sebelum diajukan;
 * hanya status `applied` yang menghasilkan movement ADJUST (BRULE-23).
 *
 * @property int $id
 * @property string $code
 * @property StockOpnameStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property int|null $decided_by
 * @property string|null $decision_reason
 * @property CarbonImmutable|null $variance_computed_at
 * @property CarbonImmutable|null $submitted_at
 * @property CarbonImmutable|null $decided_at
 * @property CarbonImmutable|null $applied_at
 * @property CarbonImmutable $created_at
 */
#[Fillable(['code', 'status', 'notes', 'created_by', 'decided_by', 'decision_reason', 'submitted_at', 'variance_computed_at', 'decided_at', 'applied_at'])]
class StockOpname extends Model
{
    /** @use HasFactory<StockOpnameFactory> */
    use HasFactory;

    protected static function newFactory(): StockOpnameFactory
    {
        return StockOpnameFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StockOpnameStatus::class,
            'submitted_at' => 'immutable_datetime',
            'variance_computed_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
            'applied_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<StockOpnameLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(StockOpnameLine::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
