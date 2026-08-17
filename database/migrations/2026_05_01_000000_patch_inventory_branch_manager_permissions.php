<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $role = Role::where('name', 'Branch Manager')->first();
        if ($role) {
            $permissions = Permission::whereIn('name', [
                'inventory_create',
                'inventory_edit',
                'inventory_delete',
                'inventory_stock_update',
                'inventory_use'
            ])->get();
            
            $role->givePermissionTo($permissions);
        }

        DB::table('permissions')->where('name', 'inventory_wastage')->update(['url' => '']);
        
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $role = Role::where('name', 'Branch Manager')->first();
        if ($role) {
            $permissions = Permission::whereIn('name', [
                'inventory_create',
                'inventory_edit',
                'inventory_delete',
                'inventory_stock_update',
                'inventory_use'
            ])->get();
            
            foreach ($permissions as $permission) {
                DB::table('role_has_permissions')
                    ->where('permission_id', $permission->id)
                    ->where('role_id', $role->id)
                    ->delete();
            }
        }
        
        DB::table('permissions')->where('name', 'inventory_wastage')->update(['url' => 'inventory/wastage']);
        
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
