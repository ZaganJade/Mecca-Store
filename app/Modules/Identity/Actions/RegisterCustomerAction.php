<?php

namespace App\Modules\Identity\Actions;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Modules\Administration\Contracts\AuditLog;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Enums\UserStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class RegisterCustomerAction
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        private readonly AuditLog $auditLog,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, ?string $ipAddress = null): User
    {
        $normalized = [
            ...$input,
            'email' => isset($input['email']) ? Str::lower(trim((string) $input['email'])) : null,
        ];

        $validated = Validator::make($normalized, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($validated, $ipAddress): User {
            $user = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->role = UserRole::Customer;
            $user->status = UserStatus::Active;
            $user->save();

            $this->auditLog->record(
                actorId: $user->id,
                actorRole: $user->role->value,
                action: 'auth.registered',
                objectType: 'user',
                objectId: (string) $user->id,
                after: [
                    'role' => $user->role->value,
                    'status' => $user->status->value,
                ],
                ipAddress: $ipAddress,
            );

            return $user;
        });
    }
}
