<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WithdrawalRequest extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function seller()
    {
        return $this->belongsTo("\App\Models\User", "userId", "id");
    }
}