<?php

namespace App\Modules\Administration\Contracts;

interface Settings
{
    public function get(string $key, mixed $default = null): mixed;
}
