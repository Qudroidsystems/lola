<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Switches permissions to the csskabba-portal naming ("View user", "Create role"…,
 * grouped by `title`) and adds permissions for every store area.
 *
 * - Old names (user-list, role-edit…) are RENAMED in place, so roles keep them.
 * - Super Admin / Admin receive every new permission, so nobody loses access.
 * - Two ready-made roles are added: Store Manager and Sales Assistant.
 * Safe to run more than once.
 */
return new class extends Migration
{
    /** new name => group title */
    public const PERMISSIONS = [
        'dashboard'             => 'Dashboard',
        'View user'             => 'User Management',
        'Create user'           => 'User Management',
        'Update user'           => 'User Management',
        'Delete user'           => 'User Management',
        'View role'             => 'Role Management',
        'Create role'           => 'Role Management',
        'Update role'           => 'Role Management',
        'Delete role'           => 'Role Management',
        'Add user-role'         => 'Role Management',
        'Update user-role'      => 'Role Management',
        'Remove user-role'      => 'Role Management',
        'View permission'       => 'Permission Management',
        'Create permission'     => 'Permission Management',
        'Update permission'     => 'Permission Management',
        'Delete permission'     => 'Permission Management',
        'View orders'           => 'Orders',
        'Update orders'         => 'Orders',
        'Export orders'         => 'Orders',
        'View transactions'     => 'Payments',
        'View sales report'     => 'Reports',
        'Use point of sale'     => 'Point of Sale',
        'View products'         => 'Products',
        'Create products'       => 'Products',
        'Update products'       => 'Products',
        'Delete products'       => 'Products',
        'Update stock'          => 'Products',
        'Manage catalogue'      => 'Catalogue',
        'View customers'        => 'Customers',
        'Update customers'      => 'Customers',
        'Manage store settings' => 'Settings',
    ];

    /** old name => new name */
    public const RENAMES = [
        'dashboard-list'        => 'dashboard',
        'user-list'             => 'View user',
        'user-create'           => 'Create user',
        'user-edit'             => 'Update user',
        'user-delete'           => 'Delete user',
        'role-list'             => 'View role',
        'role-create'           => 'Create role',
        'role-edit'             => 'Update role',
        'role-delete'           => 'Delete role',
        'role-updateuserrole'   => 'Update user-role',
        'role-romove-fromrole'  => 'Remove user-role',
        'permission-list'       => 'View permission',
        'permission-create'     => 'Create permission',
        'permission-edit'       => 'Update permission',
        'permission-delete'     => 'Delete permission',
        // names used briefly by an earlier build of this upgrade
        'order-list' => 'View orders', 'order-edit' => 'Update orders', 'order-export' => 'Export orders',
        'transaction-list' => 'View transactions', 'sales-report' => 'View sales report', 'pos-use' => 'Use point of sale',
        'product-list' => 'View products', 'product-create' => 'Create products', 'product-edit' => 'Update products',
        'product-delete' => 'Delete products', 'stock-adjust' => 'Update stock', 'catalogue-manage' => 'Manage catalogue',
        'customer-list' => 'View customers', 'customer-edit' => 'Update customers', 'settings-manage' => 'Manage store settings',
    ];

    public const PRESETS = [
        'Store Manager' => ['badge' => 'badge bg-info', 'perms' => [
            'dashboard', 'View orders', 'Update orders', 'Export orders', 'View transactions', 'View sales report',
            'Use point of sale', 'View products', 'Create products', 'Update products', 'Delete products', 'Update stock',
            'Manage catalogue', 'View customers', 'Update customers',
        ]],
        'Sales Assistant' => ['badge' => 'badge bg-success', 'perms' => [
            'dashboard', 'View orders', 'Update orders', 'Use point of sale', 'View products', 'View customers',
        ]],
    ];

    public function up(): void
    {
        $t = config('permission.table_names');
        if (!Schema::hasTable($t['permissions'])) {
            return;
        }
        $P = $t['permissions'];
        $RP = $t['role_has_permissions'];
        $MP = $t['model_has_permissions'];
        $hasTitle = Schema::hasColumn($P, 'title');
        $hasBadge = Schema::hasColumn($t['roles'], 'badge');
        $now = now();

        // 1. Rename old permissions (merge into the new one if both exist).
        foreach (self::RENAMES as $old => $new) {
            $oldId = DB::table($P)->where('name', $old)->where('guard_name', 'web')->value('id');
            if (!$oldId) {
                continue;
            }
            $newId = DB::table($P)->where('name', $new)->where('guard_name', 'web')->value('id');
            if (!$newId) {
                DB::table($P)->where('id', $oldId)->update(['name' => $new, 'updated_at' => $now]);
                continue;
            }
            foreach (DB::table($RP)->where('permission_id', $oldId)->pluck('role_id') as $roleId) {
                DB::table($RP)->updateOrInsert(['role_id' => $roleId, 'permission_id' => $newId]);
            }
            foreach (DB::table($MP)->where('permission_id', $oldId)->get() as $mp) {
                DB::table($MP)->updateOrInsert(['permission_id' => $newId, 'model_type' => $mp->model_type, 'model_id' => $mp->model_id]);
            }
            DB::table($RP)->where('permission_id', $oldId)->delete();
            DB::table($MP)->where('permission_id', $oldId)->delete();
            DB::table($P)->where('id', $oldId)->delete();
        }

        // 2. Create any missing permission; set its group title.
        foreach (self::PERMISSIONS as $name => $title) {
            $id = DB::table($P)->where('name', $name)->where('guard_name', 'web')->value('id');
            if (!$id) {
                $row = ['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now];
                if ($hasTitle) {
                    $row['title'] = $title;
                }
                DB::table($P)->insert($row);
            } elseif ($hasTitle) {
                DB::table($P)->where('id', $id)->update(['title' => $title]);
            }
        }
        $ids = DB::table($P)->whereIn('name', array_keys(self::PERMISSIONS))->pluck('id', 'name');

        $grant = function (int $roleId, array $names) use ($RP, $ids) {
            foreach ($names as $n) {
                if (isset($ids[$n])) {
                    DB::table($RP)->updateOrInsert(['role_id' => $roleId, 'permission_id' => $ids[$n]]);
                }
            }
        };

        // 3. Existing admin roles keep full access.
        foreach (['Super Admin', 'Admin', 'admin'] as $roleName) {
            if ($id = DB::table($t['roles'])->where('name', $roleName)->value('id')) {
                $grant($id, array_keys(self::PERMISSIONS));
            }
        }

        // 4. Ready-made roles (only created if missing; never overwritten).
        foreach (self::PRESETS as $roleName => $preset) {
            if (!DB::table($t['roles'])->where('name', $roleName)->exists()) {
                $row = ['name' => $roleName, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now];
                if ($hasBadge) {
                    $row['badge'] = $preset['badge'];
                }
                $grant(DB::table($t['roles'])->insertGetId($row), $preset['perms']);
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Intentionally left in place so staff are never locked out.
    }
};
