<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Service;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //
        $services = [
            'Elderly Care',
            'Child Care',
            'Disability Care',
            'Mental Health Care',
            'Palliative Care',
            'Rehabilitation Care',
            'Home Care',
            'Respite Care',
            'Dementia Care',
            "Alzheimer's Care"
        ];

        foreach ($services as $serviceName) {
            Service::create([
                'name' => $serviceName,
                'status' => 'active'
            ]);
        }
    }
}
