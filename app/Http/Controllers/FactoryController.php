<?php

namespace App\Http\Controllers;

use App\Models\ProductionBatch;
use Illuminate\Contracts\View\View;

class FactoryController extends Controller
{
    public function index(): View
    {
        return view('production.factory', ProductionBatch::factoryData() + [
            'screen' => 'production.factory', 'scenarioQuery' => [], 'scenario' => null, 'selectedRun' => null,
        ]);
    }
}
