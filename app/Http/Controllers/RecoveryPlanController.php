<?php

namespace App\Http\Controllers;

use App\Models\RecoveryPlan;
use App\Models\SimulationRun;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RecoveryPlanController extends Controller
{
    public function index(Request $request, RecoveryPlan $plans): View
    {
        $run = SimulationRun::selected($request->query('run'));
        $context = $run?->resultContext() ?? ['selectedRun' => null, 'scenario' => null, 'supplier' => null];

        return view('recovery-plans.index', $context + $plans->presentation($context['scenario']) + [
            'screen' => 'recovery-plans.index',
            'runs' => SimulationRun::history(),
            'scenarioQuery' => [],
        ]);
    }
}
