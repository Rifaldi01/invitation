<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')
            || ! Schema::hasTable('permissions')
            || ! Schema::hasTable('role_has_permissions')
            || ! Schema::hasTable('model_has_roles')
            || ! Schema::hasTable('users')) {
            return;
        }

        $now = now();
        $permissionNames = [
            'access-admin',
            'manage-users',
            'manage-plans',
            'manage-roles',
            'access-master',
            'manage-templates',
            'manage-media',
            'create-invitations',
            'edit-own-invitations',
            'delete-own-invitations',
            'manage-recipients',
        ];

        foreach ($permissionNames as $name) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $name,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $rolePermissions = [
            'admin_master' => $permissionNames,
            'admin' => [
                'access-admin',
                'manage-users',
                'manage-plans',
            ],
            'user' => [
                'create-invitations',
                'edit-own-invitations',
                'delete-own-invitations',
                'manage-recipients',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissions) {
            DB::table('roles')->insertOrIgnore([
                'name' => $roleName,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $roleId = DB::table('roles')
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->value('id');

            foreach ($permissions as $permissionName) {
                $permissionId = DB::table('permissions')
                    ->where('name', $permissionName)
                    ->where('guard_name', 'web')
                    ->value('id');

                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }

        foreach (DB::table('users')->select(['id', 'role'])->cursor() as $user) {
            $legacyRole = in_array($user->role, ['admin_master', 'admin', 'user'], true)
                ? $user->role
                : 'user';

            $roleId = DB::table('roles')
                ->where('name', $legacyRole)
                ->where('guard_name', 'web')
                ->value('id');

            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => $roleId,
                'model_type' => 'App\\Models\\User',
                'model_id' => $user->id,
            ]);
        }
    }

    public function down(): void
    {
        // Keep role assignments and permission records intact on rollback.
        // Removing them automatically could revoke access from existing accounts.
    }
};
