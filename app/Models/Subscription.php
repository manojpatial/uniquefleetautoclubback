<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;
    protected $guarded = [];
    public function Plan()
    {
        return $this->hasOne(SubscriptionPlan::class, 'id', 'planId');
    }
    public function User()
    {
        return $this->belongsTo(User::class);
    }

    public function Car()
    {
        return $this->belongsTo(Car::class, 'carId', 'id');
    }
}
