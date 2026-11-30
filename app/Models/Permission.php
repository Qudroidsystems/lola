<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

/** Permissions always belong to the "web" guard (see App\Models\Role). */
class Permission extends SpatiePermission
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

    public static function findByName(string $name, $guardName = null): \Spatie\Permission\Contracts\Permission
    {
        return parent::findByName($name, $guardName ?? 'web');
    }

    public static function findById(int $id, $guardName = null): \Spatie\Permission\Contracts\Permission
    {
        return parent::findById($id, $guardName ?? 'web');
    }

    public static function findOrCreate(string $name, $guardName = null): \Spatie\Permission\Contracts\Permission
    {
        return parent::findOrCreate($name, $guardName ?? 'web');
    }
}
