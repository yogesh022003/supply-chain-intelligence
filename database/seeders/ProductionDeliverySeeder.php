<?php

namespace Database\Seeders;

use App\Models\DeliveryPartner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductionDeliverySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach ([
                ['DP-001', 'BlueRoute Logistics', '+91 9XXXX 01001', 'TRK-001', 120],
                ['DP-002', 'NorthStar Freight', '+91 9XXXX 01002', 'TRK-002', 160],
                ['DP-003', 'CityLink Transport', '+91 9XXXX 01003', 'TRK-003', 200],
            ] as [$code, $name, $phone, $truckCode, $capacity]) {
                $partner = DeliveryPartner::firstOrCreate(['code' => $code], ['name' => $name, 'phone' => $phone]);
                $partner->truck()->firstOrCreate([], ['code' => $truckCode, 'capacity_points' => $capacity]);
            }
        });
    }
}
