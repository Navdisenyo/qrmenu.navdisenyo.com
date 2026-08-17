<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $exists = DB::table('permissions')->where('name', 'payment-gateways')->exists();

        if (!$exists) {
            $permissionId = DB::table('permissions')->insertGetId([
                'title'      => 'Payment Gateway',
                'name'       => 'payment-gateways',
                'guard_name' => 'sanctum',
                'url'        => 'payment-gateways',
                'parent'     => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('role_has_permissions')->insert([
                'permission_id' => $permissionId,
                'role_id'       => Role::ADMIN,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')->where('name', 'payment-gateways')->value('id');

        if ($permissionId) {
            DB::table('role_has_permissions')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
