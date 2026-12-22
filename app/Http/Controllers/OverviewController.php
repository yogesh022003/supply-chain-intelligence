<?php

namespace App\Http\Controllers;

use App\Models\Overview;
use App\Models\SupplyNetwork;
use App\Services\SimulationScenario;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OverviewController extends Controller
{
    public function index(Request $request, SimulationScenario $scenarios, Overview $overview, SupplyNetwork $network): View
    {
        [$suppliers, $lastDate] = $scenarios->inputs();
        $preview = $scenarios->preview($request->only(SimulationScenario::FIELDS), $suppliers, $lastDate);

        return view('overview', $preview + [
            'screen' => 'overview',
            'selectedRun' => null,
            'suppliers' => $suppliers,
            'warehouseNames' => $network->warehouses(),
            'history' => $overview->history($suppliers, CarbonImmutable::parse(DatabaseSeeder::SNAPSHOT)),
        ]);
    }
}
