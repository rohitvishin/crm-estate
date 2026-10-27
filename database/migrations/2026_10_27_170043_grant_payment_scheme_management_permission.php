<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->updateOrInsert(['slug' => 'payment-schemes.manage'], [
            'name' => 'Manage Payment Schemes',
            'module' => 'Payment Scheme',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $administratorId = DB::table('roles')->where('slug', 'administrator')->value('id');
        $permissionId = DB::table('permissions')->where('slug', 'payment-schemes.manage')->value('id');

        if ($administratorId && $permissionId) {
            DB::table('role_permissions')->updateOrInsert([
                'role_id' => $administratorId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('slug', 'payment-schemes.manage')->value('id');
        if ($permissionId) {
            DB::table('role_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
