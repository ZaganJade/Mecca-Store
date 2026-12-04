<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Identity\Actions\CreateInternalUserAction;
use App\Modules\Identity\Domain\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Config;

class InternalUsersSeeder extends Seeder
{
    public function run(): void
    {
        // Privileged demo users must never be provisioned by deployment seeding.
        if (! app()->environment('local', 'testing')) {
            return;
        }

        /** @var CreateInternalUserAction $createInternalUser */
        $createInternalUser = app(CreateInternalUserAction::class);

        $accounts = [
            [
                'name' => Config::string('identity.seed.owner.name', 'Owner Mecca Store'),
                'email' => Config::string('identity.seed.owner.email', 'owner@meccastore.test'),
                'password' => Config::string('identity.seed.owner.password', 'password'),
                'role' => UserRole::Owner,
            ],
            [
                'name' => Config::string('identity.seed.admin.name', 'Admin Mecca Store'),
                'email' => Config::string('identity.seed.admin.email', 'admin@meccastore.test'),
                'password' => Config::string('identity.seed.admin.password', 'password'),
                'role' => UserRole::Admin,
            ],
        ];

        foreach ($accounts as $account) {
            if (User::query()->where('email', $account['email'])->exists()) {
                continue;
            }

            $createInternalUser->execute(
                name: $account['name'],
                email: $account['email'],
                password: $account['password'],
                role: $account['role'],
                actorId: null,
                actorRole: 'seeder',
                reason: 'Seed akun internal awal',
            );
        }
    }
}
