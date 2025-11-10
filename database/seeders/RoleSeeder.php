<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use DB;
use App\Models\RoleHasPermission;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            'super-admin' => [],
            'admin' => [],
            'sale-person' => [],
            'member' => []
        ];

        DB::beginTransaction();
        try {

            foreach ($data as $roleName => $permissionIds) {
                $role = Role::where('name', $roleName)
                    ->first();
                $roleId;
                if ($role == null) {
                    $roleId = Role::insertGetId([
                        'name' => $roleName,
                        'guard_name' => 'sanctum',
                    ]);
                }
                $roleId = $role == null ? $roleId : $role->id;
                $rolePermissions = [];
                foreach ($permissionIds as $pId) {
                    $checkPermission = RoleHasPermission::where('permission_id', $pId)
                        ->where('role_id', $roleId)
                        ->first();

                    if ($checkPermission == null) {

                        $rolePermissions[] = [
                            'permission_id' => $pId,
                            'role_id' => $roleId
                        ];
                    }
                }

                RoleHasPermission::insert($rolePermissions);
            }

            DB::commit();
        } catch (\Exception $e) {

            DB::rollback();
            Log::error($e);
        }
    }
}
