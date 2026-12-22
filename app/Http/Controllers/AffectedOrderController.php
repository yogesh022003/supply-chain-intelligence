<?php

namespace App\Http\Controllers;

use App\Models\AffectedOrder;
use App\Models\SimulationRun;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AffectedOrderController extends Controller
{
    public function index(Request $request, AffectedOrder $orders): View
    {
        $run = SimulationRun::selected($request->query('run'));
        $context = $run?->resultContext() ?? ['selectedRun' => null, 'scenario' => null, 'supplier' => null];

        return view('affected-orders.index', $context + [
            'screen' => 'affected-orders.index',
            'runs' => SimulationRun::history(),
            'scenarioQuery' => [],
            'affectedOrders' => $orders->rows($context['scenario']),
        ]);
    }
}
