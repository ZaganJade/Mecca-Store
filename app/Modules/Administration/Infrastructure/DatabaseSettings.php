<?php

namespace App\Modules\Administration\Infrastructure;

use App\Modules\Administration\Contracts\Settings;
use Illuminate\Support\Facades\DB;

final class DatabaseSettings implements Settings
{
    public function get(string $key, mixed $default = null): mixed
    {
        $raw = DB::table('settings')->where('key', $key)->value('value');

        if ($raw === null) {
            return $default;
        }

        return json_decode((string) $raw, true);
    }
}
