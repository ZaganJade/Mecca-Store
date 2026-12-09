<?php

namespace App\Modules\Identity\Domain\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $role
 * @property string $permission nilai `Identity\Contracts\Permission`
 */
#[Fillable(['role', 'permission'])]
class RolePermission extends Model {}
