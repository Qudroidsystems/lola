<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permissions for each admin area, plus two ready-made roles.
 * Existing "Super Admin" and "Admin" roles receive every new permission so
 * nobody loses access. Safe to run more than once.
 */
return new class extends Migration
{
    public const PERMISSIONS = [
        'order-list'      => 'orders',    // view orders & invoices
        'order-edit'      => 'orders',    // change status, mark paid / refunded
        'order-export'    => 'orders',
        'transaction-list'=> 'payments',
        'sales-report'    => 'reports',
        'pos-use'         => 'pos',
        'product-list'    => 'products',
        'product-create'  => 'products',
        'product-edit'    => 'products',
        'product-delete'  => 'products',
        'stock-adjust'    => 'products',
        'catalogue-manage'=> 'catalogue', // categories, brands, tags, units, variants, stores
        'customer-list'   => 'customers',
        'customer-edit'   => 'customers', // disable / re-activate shoppers
        'settings-manage' => 'settings',  // store settings & payment keys
    ];

    public const PRESETS = [
        'Store Manager' => ['badge' => 'info', 'perms' => [
            'order-list', 'order-edit', 'order-export', 'transaction-list', 'sales-report', 'pos-use',
            'product-list', 'product-create', 'product-edit', 'product-delete', 'stock-adjust', 'catalogue-manage',
            'customer-list', 'customer-edit',
        ]],
        'Sales Assistant' => ['badge' => 'success', 'perms' => [
            'order-list', 'order-edit', 'pos-use', 'product-list', 'customer-list',
        ]],
    ];

    public function up(): void
    {
        $tables = config('permission.table_names');
        if (!Schema::hasTable($tables['permissions'])) {
            return;
        }
        $now = now();
        $hasTitle = Schema::hasColumn($tables['permissions'], 'title');
        $hasBadge = Schema::hasColumn($tables['roles'], 'badge');

        foreach (self::PERMISSIONS as $name => $group) {
            if (!DB::table($tables['permissions'])->where('name', $name)->where('guard_name', 'web')->exists()) {
                $row = ['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now];
                if ($hasTitle) {
                    $row['title'] = $group;
                }
                DB::table($tables['permissions'])->insert($row);
            }
        }
        $ids = DB::table($tables['permissions'])->whereIn('name', array_keys(self::PERMISSIONS))->pluck('id', 'name');

        $grant = function (int $roleId, array $names) use ($tables, $ids) {
            foreach ($names as $n) {
                if (!isset($ids[$n])) {
                    continue;
                }
                $exists = DB::table($tables['role_has_permissions'])->where('role_id', $roleId)->where('permission_id', $ids[$n])->exists();
                if (!$exists) {
                    DB::table($tables['role_has_permissions'])->insert(['role_id' => $roleId, 'permission_id' => $ids[$n]]);
                }
            }
        };

        foreach (['Super Admin', 'Admin', 'admin'] as $roleName) {
            if ($id = DB::table($tables['roles'])->where('name', $roleName)->value('id')) {
                $grant($id, array_keys(self::PERMISSIONS));
            }
        }

        foreach (self::PRESETS as $roleName => $preset) {
            $id = DB::table($tables['roles'])->where('name', $roleName)->value('id');
            if (!$id) {
                $row = ['name' => $roleName, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now];
                if ($hasBadge) {
                    $row['badge'] = $preset['badge'];
                }
                $id = DB::table($tables['roles'])->insertGetId($row);
                $grant($id, $preset['perms']);
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Leave permissions in place; removing them could lock staff out.
    }
};
