<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'walk-ins.create' => 'Walk-In Management',
            'walk-ins.edit' => 'Walk-In Management',
            'walk-ins.delete' => 'Walk-In Management',
            'walk-ins.convert' => 'Walk-In Management',
            'walk-ins.duplicates.override' => 'Walk-In Management',
        ];
        $now = now();

        foreach ($permissions as $slug => $module) {
            DB::table('permissions')->updateOrInsert(['slug' => $slug], [
                'name' => str($slug)->replace('.', ' ')->replace('-', ' ')->title()->toString(),
                'module' => $module,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $administratorId = DB::table('roles')->where('slug', 'administrator')->value('id');
        if ($administratorId) {
            foreach ([...array_keys($permissions), 'walk-ins.view'] as $slug) {
                $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');
                if ($permissionId) {
                    DB::table('role_permissions')->updateOrInsert([
                        'role_id' => $administratorId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }

        $salesId = DB::table('roles')->where('slug', 'sales')->value('id');
        if ($salesId) {
            foreach (['walk-ins.view', 'walk-ins.create', 'walk-ins.edit', 'walk-ins.convert'] as $slug) {
                $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');
                if ($permissionId) {
                    DB::table('role_permissions')->updateOrInsert([
                        'role_id' => $salesId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }

        $organizationId = DB::table('organizations')->where('status', 'active')->orderBy('id')->value('id')
            ?? DB::table('organizations')->orderBy('id')->value('id');

        if ($organizationId) {
            foreach (config('walk_ins.default_sources', []) as $source) {
                DB::table('lead_sources')->insertOrIgnore([
                    'organization_id' => $organizationId,
                    'name' => $source,
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $slugs = [
            'walk-ins.create',
            'walk-ins.edit',
            'walk-ins.delete',
            'walk-ins.convert',
            'walk-ins.duplicates.override',
        ];
        $permissionIds = DB::table('permissions')->whereIn('slug', $slugs)->pluck('id');

        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
