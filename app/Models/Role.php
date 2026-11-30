<?php

namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Roles always belong to the "web" guard. Staff sign in through a separate
 * "admin" guard, but they share the same users, roles and permissions — so
 * lookups must not follow whichever guard happens to be active.
 */
class Role extends SpatieRole
{
    public function __construct(array $attributes = [])
    {
        $attributes['guard_name'] ??= 'web';
        parent::__construct($attributes);
    }

    public static function create(array $attributes = [])
    {
        $attributes['guard_name'] ??= 'web';
        return parent::create($attributes);
    }

    public static function findByName(string $name, $guardName = null): \Spatie\Permission\Contracts\Role
    {
        return parent::findByName($name, $guardName ?? 'web');
    }

    public static function findById(int $id, $guardName = null): \Spatie\Permission\Contracts\Role
    {
        return parent::findById($id, $guardName ?? 'web');
    }

    public static function findOrCreate(string $name, $guardName = null): \Spatie\Permission\Contracts\Role
    {
        return parent::findOrCreate($name, $guardName ?? 'web');
    }
}
