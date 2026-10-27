<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'projects.create' => 'Project Management',
            'projects.edit' => 'Project Management',
            'projects.deactivate' => 'Project Management',
            'projects.towers.manage' => 'Project Management',
            'projects.unit-types.manage' => 'Project Management',
            'projects.documents.view' => 'Project Documents',
            'projects.documents.view-sensitive' => 'Project Documents',
            'projects.documents.manage' => 'Project Documents',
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
            foreach ([...array_keys($permissions), 'projects.view'] as $slug) {
                $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');
                DB::table('role_permissions')->updateOrInsert([
                    'role_id' => $administratorId,
                    'permission_id' => $permissionId,
                ]);
            }
        }

        $salesId = DB::table('roles')->where('slug', 'sales')->value('id');
        $projectViewId = DB::table('permissions')->where('slug', 'projects.view')->value('id');
        if ($salesId && $projectViewId) {
            DB::table('role_permissions')->updateOrInsert([
                'role_id' => $salesId,
                'permission_id' => $projectViewId,
            ]);
        }
    }

    public function down(): void
    {
        $slugs = [
            'projects.create',
            'projects.edit',
            'projects.deactivate',
            'projects.towers.manage',
            'projects.unit-types.manage',
            'projects.documents.view',
            'projects.documents.view-sensitive',
            'projects.documents.manage',
        ];
        $permissionIds = DB::table('permissions')->whereIn('slug', $slugs)->pluck('id');

        DB::table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
