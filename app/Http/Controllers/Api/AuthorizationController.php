<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Validator, Auth, DB, Gate, File, Mail, Hash, Storage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use \Carbon\Carbon;
use App\Helpers\Response as R;
use App\Helpers\Helper;

use Spatie\Permission\Models\Permission;
// use Spatie\Permission\Models\Role;

use App\Models\Role;
use App\Models\RoleHasPermission;
use App\Models\ModelHasRole;
use App\Models\ModelHasPermission;

class AuthorizationController extends Controller
{
    public function __construct(Request $request, Helper $helper)
    {
        $this->request = $request;
        $this->helper = $helper;
        $this->perPage = config('constants.per_page');
    }

    public function Permissions()
    {
        $filters = $this->request->all();

        $data  = Permission::where('id', '>', 0);

        if (isset($filters['keyword']) && $filters['keyword'] != 'null') {
            $data->where('name', 'like', '%' . $filters['keyword'] . '%');
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $data->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success('List', isset($filters['page']) ? $data->paginate($filters['per_page']) : $data->get());
    }

    public function Roles()
    {
        $filters = $this->request->all();

        $data  = Role::with('permissions');


        if (isset($filters['keyword']) && $filters['keyword'] != 'null') {
            $data->where('name', 'like', '%' . $filters['keyword'] . '%');
        }

        if (isset($filters['order']) && $filters['order'] != 'null' && isset($filters['order_by']) && $filters['order_by'] != 'null') {
            $data->orderBy($filters['order_by'], $filters['order']);
        }

        return R::Success('List', isset($filters['page']) ? $data->paginate($filters['per_page']) : $data->get());
    }

    public function CreateRole()
    {

        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'name' => 'required|max:250',
            'permissionIds' => 'required|array'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $check = Role::where('name', $inputs['name'])

            ->first();

        if ($check != null) {
            return R::SimpleError(__('Role already exists'));
        }

        unset($inputs['permissionIds']);
        $inputs['guard_name'] = 'sanctum';

        $data = Role::create($inputs);

        $rolePermissions = [];
        foreach ($this->request->permissionIds as $pId) {
            $rolePermissions[] = [
                'permission_id' => $pId,
                'role_id' => $data->id
            ];
        }

        RoleHasPermission::insert($rolePermissions);

        $data = Role::with('permissions')
            ->find($data->id);

        return R::Success(__('Role created successfully'), $data);
    }

    public function UpdateRole()
    {

        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'role_id' => 'required|integer',
            'name' => 'required|max:250',
            'permissionIds' => 'required|array'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        unset($inputs['permissionIds']);

        $data = Role::create($inputs);

        $rolePermissions = [];
        foreach ($this->request->permissionIds as $pId) {
            $rolePermissions[] = [
                'permission_id' => $pId,
                'role_id' => $data->id
            ];
        }

        RoleHasPermission::insert($rolePermissions);

        $data = Role::with('permissions')
            ->find($data->id);

        return R::Success(__('Role updated successfully'), $data);
    }

    public function UpdateRolePermission()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'name' => 'required|max:250',
            'id' => 'required|integer',
            'permissionIds' => 'required|array'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        $check = Role::where('name', $inputs['name'])
            ->where('id', '!=', $inputs['id'])
            ->first();

        if ($check != null) {
            return R::SimpleError(__('Role already exists'));
        }

        Role::find($inputs['id'])
            ->update(['name' => $inputs['name']]);

        RoleHasPermission::where('role_id', $inputs['id'])
            ->whereNotIn('permission_id', $this->request->permissionIds)
            ->delete();

        $RIds =  RoleHasPermission::where('role_id', $inputs['id'])
            ->whereIn('permission_id', $this->request->permissionIds)
            ->pluck('permission_id');



        $pIds = array_diff($this->request->permissionIds, $RIds->toArray());

        $userRoles = [];
        foreach ($pIds as $pId) {
            $userRoles[] = [
                'permission_id' => $pId,
                'role_id' => $inputs['id'],
            ];
        }

        RoleHasPermission::insert($userRoles);
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $data = Role::with('permissions')
            ->find($inputs['id']);

        return R::Success(__('Updated successfully'), $data);
    }

    public function AddUserRoles()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'user_id' => 'required|integer',
            'roleIds' => 'nullable|array'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        ModelHasRole::where('model_id', $inputs['user_id'])
            ->whereNotIn('role_id', $this->request->roleIds)
            ->delete();

        $userRIds =  ModelHasRole::where('model_id', $inputs['user_id'])
            ->whereIn('role_id', $this->request->roleIds)
            ->pluck('role_id');



        $newRIds = array_diff($this->request->roleIds, $userRIds->toArray());

        $userRoles = [];
        foreach ($newRIds as $rId) {
            $userRoles[] = [
                'role_id' => $rId,
                'model_type' => 'App\Models\User',
                'model_id' => $inputs['user_id'],
            ];
        }

        ModelHasRole::insert($userRoles);

        return R::Success(__('User role added successfully'));
    }

    public function AssignPermissions()
    {
        $inputs = $this->request->all();
        $v = Validator::make($inputs, [
            'user_id' => 'required|integer',
            'permissionIds' => 'nullable|array'
        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        ModelHasPermission::where('model_id', $inputs['user_id'])
            ->whereNotIn('permission_id', $this->request->permissionIds)
            ->delete();

        $userPIds =  ModelHasPermission::where('model_id', $inputs['user_id'])
            ->whereIn('permission_id', $this->request->permissionIds)
            ->pluck('permission_id');

        $newPIds = array_diff($this->request->permissionIds, $userPIds->toArray());

        $userPermissions = [];

        foreach ($newPIds as $pId) {
            $userPermissions[] = [
                'permission_id' => $pId,
                'model_type' => 'App\Models\User',
                'model_id' => $inputs['user_id'],
            ];
        }

        ModelHasPermission::insert($userPermissions);
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return R::Success(__('User permissions added successfully'));
    }


    public function DeleteRole()
    {
        $inputs = $this->request->all();

        $v = Validator::make($inputs, [
            'id' => 'required|integer',

        ]);

        if ($v->fails()) {
            return R::ValidationError($v->errors());
        }

        DB::beginTransaction();
        try {

            ModelHasRole::where('role_id', $inputs['id'])
                ->delete();

            RoleHasPermission::where('role_id', $inputs['id'])
                ->delete();

            Role::find($inputs['id'])
                ->delete();

            DB::commit();
            return R::Success(__('Deleted successfully'));
        } catch (Exception $e) {
            DB::rollback();
            return R::SimpleError(__('Some Error'));
        }
    }
}
