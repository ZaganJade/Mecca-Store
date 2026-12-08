<?php

namespace App\Modules\Identity\Contracts;

/**
 * Public authorization ability names consumed by other modules.
 */
final class IdentityAbilities
{
    public const ACCESS_ADMIN = 'access-admin';

    public const OWNER_ONLY = 'owner-only';

    public const SHOP = 'shop';

    private function __construct() {}
}
