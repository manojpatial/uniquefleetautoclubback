<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoleHasPermission extends Model
{
	public $timestamps = false;
    protected $guarded = [];

    // public function RoleHasPermission()
    // {
    //     return $this->belongsTo('App\Models\User' , 'id' , 'id');
    // }

}
