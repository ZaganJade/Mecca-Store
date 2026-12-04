<?php

namespace App\Modules\Identity\Domain;

use App\Models\User;
use App\Modules\Administration\Contracts\Settings;

final class TotpPolicy
{
    public function __construct(
        private readonly Settings $settings,
    ) {}

    /**
     * @return list<string>
     */
    public function requiredRoles(): array
    {
        $configured = $this->settings->get('security.totp_roles', ['owner', 'admin']);

        if (! is_array($configured)) {
            return ['owner', 'admin'];
        }

        $roles = [];
        foreach ($configured as $role) {
            if (is_string($role) && trim($role) !== '') {
                $roles[] = strtolower(trim($role));
            }
        }

        return $roles;
    }

    public function isRequiredFor(User $user): bool
    {
        return in_array($user->role->value, $this->requiredRoles(), true);
    }

    public function needsSetup(User $user): bool
    {
        return $this->isRequiredFor($user) && ! $user->hasEnabledTwoFactorAuthentication();
    }
}
