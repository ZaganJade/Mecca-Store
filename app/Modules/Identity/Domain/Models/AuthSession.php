<?php

namespace App\Modules\Identity\Domain\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int $user_id
 * @property string $session_id
 * @property string|null $ip_address_masked
 * @property string|null $user_agent
 * @property Carbon $logged_in_at
 * @property Carbon|null $last_active_at
 * @property Carbon|null $revoked_at
 */
class AuthSession extends Model
{
    use HasUlids;

    protected $table = 'auth_sessions';

    protected $fillable = [
        'user_id',
        'session_id',
        'ip_address_masked',
        'user_agent',
        'logged_in_at',
        'last_active_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'logged_in_at' => 'datetime',
            'last_active_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
