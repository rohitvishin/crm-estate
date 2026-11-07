<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! DB::table('organizations')->exists()) {
            $name = config('app.organization_name', config('app.name', 'Real Estate CRM'));
            DB::table('organizations')->insert([
                'name' => $name,
                'slug' => Str::slug($name),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $organizationId = DB::table('organizations')->where('status', 'active')->orderBy('id')->value('id')
            ?? DB::table('organizations')->orderBy('id')->value('id');
        foreach (config('walk_ins.default_sources', []) as $source) {
            DB::table('lead_sources')->insertOrIgnore([
                'organization_id' => $organizationId,
                'name' => $source,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissions = [
            'dashboard.view' => 'Dashboard', 'walk-ins.view' => 'Walk-In Management',
            'walk-ins.create' => 'Walk-In Management', 'walk-ins.edit' => 'Walk-In Management',
            'walk-ins.delete' => 'Walk-In Management', 'walk-ins.convert' => 'Walk-In Management',
            'walk-ins.duplicates.override' => 'Walk-In Management', 'inventory.view' => 'Inventory',
            'inventory.manage' => 'Inventory',
            'bookings.view' => 'Bookings', 'bookings.create' => 'Bookings', 'payments.view' => 'Payments',
            'payments.manage' => 'Payments', 'payment-schemes.view' => 'Payment Scheme',
            'payment-schemes.manage' => 'Payment Scheme',
            'projects.view' => 'Project Management', 'projects.create' => 'Project Management',
            'projects.edit' => 'Project Management', 'projects.deactivate' => 'Project Management',
            'projects.towers.manage' => 'Project Management', 'projects.unit-types.manage' => 'Project Management',
            'projects.documents.view' => 'Project Documents', 'projects.documents.view-sensitive' => 'Project Documents',
            'projects.documents.manage' => 'Project Documents', 'customer-documents.view-sensitive' => 'Customer Documents',
            'users.manage' => 'User Management', 'roles.manage' => 'Role Management',
        ];

        foreach ($permissions as $slug => $module) {
            DB::table('permissions')->updateOrInsert(['slug' => $slug], [
                'name' => str($slug)->replace('.', ' ')->replace('-', ' ')->title()->toString(),
                'module' => $module, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $assignments = [
            'administrator' => array_keys($permissions),
            'sales' => [
                'dashboard.view', 'walk-ins.view', 'walk-ins.create', 'walk-ins.edit', 'walk-ins.convert',
                'inventory.view', 'bookings.view', 'bookings.create', 'payment-schemes.view', 'projects.view',
            ],
            'accounts' => ['dashboard.view', 'bookings.view', 'payments.view', 'payments.manage', 'payment-schemes.view'],
        ];
        foreach ($assignments as $slug => $granted) {
            $roleId = DB::table('roles')->where('slug', $slug)->value('id');
            $roleValues = ['name' => str($slug)->title()->toString(), 'description' => "Internal {$slug} role.", 'updated_at' => now()];
            if ($roleId) {
                DB::table('roles')->where('id', $roleId)->update($roleValues);
            } else {
                $roleId = DB::table('roles')->insertGetId($roleValues + ['slug' => $slug, 'created_at' => now()]);
            }
            foreach ($granted as $permission) {
                $permissionId = DB::table('permissions')->where('slug', $permission)->value('id');
                DB::table('role_permissions')->updateOrInsert(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }

        $this->call(UserSeeder::class);
    }
}
