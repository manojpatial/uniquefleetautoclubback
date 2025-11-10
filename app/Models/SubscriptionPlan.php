<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function ServiceStations()
    {
        return $this->belongsToMany(ServiceStation::class, 'subscription_plan_service_stations', 'subscriptionPlanId', 'serviceStationId');
    }
}
