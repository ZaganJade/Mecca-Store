<?php

namespace Database\Seeders;

use App\Models\User;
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
            AgentLevelSeeder::class,
            InternalUsersSeeder::class,
        ]);

        // Katalog demo hanya untuk development lokal supaya katalog publik dan detail
        // produk bisa dicoba. Test memanggil CatalogDemoSeeder sendiri bila perlu.
        if (app()->environment('local')) {
            $this->call(CatalogDemoSeeder::class);
        }

        if (app()->environment('local', 'testing') && ! User::query()->where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }
    }
}
