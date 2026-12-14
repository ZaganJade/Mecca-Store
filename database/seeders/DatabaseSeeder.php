<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Customer\Domain\AgentProfile;
use App\Modules\Identity\Domain\Enums\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SettingsSeeder::class,
            ContentPageSeeder::class,
            AgentLevelSeeder::class,
            InternalUsersSeeder::class,
        ]);

        // Katalog demo hanya untuk development lokal supaya katalog publik dan detail
        // produk bisa dicoba. Test memanggil CatalogDemoSeeder sendiri bila perlu.
        if (app()->environment('local')) {
            $this->call(CatalogDemoSeeder::class);

            // Akun demo pelanggan & agen yang dirujuk README dan docs/screenshots (password `password`).
            if (! User::query()->where('email', 'customer.demo@meccastore.test')->exists()) {
                User::factory()->create(['name' => 'Pelanggan Demo', 'email' => 'customer.demo@meccastore.test']);
            }

            if (! User::query()->where('email', 'agent.demo@meccastore.test')->exists()) {
                AgentProfile::factory()->active()->create([
                    'user_id' => User::factory()->role(UserRole::Agent)->create([
                        'name' => 'Agen Demo',
                        'email' => 'agent.demo@meccastore.test',
                    ])->id,
                    'business_name' => 'Toko Demo',
                ]);
            }
        }

        if (app()->environment('local', 'testing') && ! User::query()->where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }
    }
}
