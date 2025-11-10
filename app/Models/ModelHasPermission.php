<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelHasPermission extends Model
{   
    public $timestamps = false;
    protected $guarded = [];

    public function User()
    {
        return $this->belongsTo('App\Models\User');
    }

    public function Employee()
    {
        return $this->belongsTo('App\Models\Employee');
    }

    public function Permission()
    {
        return $this->hasOne('Spatie\Permission\Models\Permission', 'id', 'permission_id');
    }
}
