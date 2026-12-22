<?php

namespace App\Http\Controllers;

use App\Models\SupplyNetwork;
use App\Services\SimulationScenario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SupplyNetworkController extends Controller
{
    public function index(Request $request, SimulationScenario $scenarios, SupplyNetwork $network): View
    {
        [$suppliers, $lastDate] = $scenarios->inputs();
        $preview = $scenarios->preview($request->only(SimulationScenario::FIELDS), $suppliers, $lastDate);
        $supplierDetail = $network->supplierDetail(
            $request->query('detail_supplier'), $suppliers, $preview['supplier'], $preview['scenario'],
        );
        $selectedLocation = $request->query('detail_location');
        abort_if($selectedLocation !== null && ($supplierDetail !== null || ! in_array(
            $selectedLocation, ['pune-factory', 'mumbai-warehouse', 'bengaluru-warehouse'], true,
        )), 404);

        return view('supply-network.index', $preview + $network->locationDetails($selectedLocation, DatabaseSeeder::SNAPSHOT) + [
            'screen' => 'supply-network.index',
            'selectedRun' => null,
            'snapshot' => DatabaseSeeder::SNAPSHOT,
            'suppliers' => $suppliers,
            'warehouseNames' => $network->warehouses(),
            'supplierDetail' => $supplierDetail,
            'selectedLocation' => $selectedLocation,
        ]);
    }
}
