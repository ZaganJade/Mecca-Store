<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permission granular per role (FR-003, Story 15.2). Katalog permission =
 * enum `Identity\Contracts\Permission`; owner selalu memegang semuanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20);
            $table->string('permission', 64);
            $table->timestamps();

            $table->unique(['role', 'permission']);
        });

        // Default: admin tetap memegang semua fungsi operasional seperti sebelum Story 15.2.
        $now = now();
        DB::table('role_permissions')->insert(array_map(
            fn (string $permission): array => ['role' => 'admin', 'permission' => $permission, 'created_at' => $now, 'updated_at' => $now],
            ['catalog.manage', 'inventory.manage', 'order.manage', 'payment.manage', 'fulfillment.manage', 'promotion.manage', 'customer.manage', 'analytics.view'],
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
