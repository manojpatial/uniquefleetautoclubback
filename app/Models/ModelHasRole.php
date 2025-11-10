<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelHasRole extends Model
{   
    public $timestamps = false;
    protected $guarded = [];

    public function User()
    {
        return $this->belongsTo('App\Models\User');
    }

    // public function Employee()
    // {
    //     return $this->belongsTo('App\Models\Employee');
    // }

    public function Role()
    {
        return $this->hasOne('Spatie\Permission\Models\Role', 'id', 'role_id');
    }
}
