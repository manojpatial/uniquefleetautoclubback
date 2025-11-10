<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
	public $timestamps = false;
    protected $guarded = [];

    // public function permissions(){
    //     return $this->hasMany('App\Models\RoleHasPermission' , 'role_id' , 'id');
    // }

    public function permissions(){
        return $this->belongsToMany(Permission::class, 'role_has_permissions', 'role_id', 'permission_id');
    }
}
