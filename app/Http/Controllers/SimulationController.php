<?php

namespace App\Http\Controllers;

use App\Models\SimulationRun;
use App\Services\SimulationScenario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;

class SimulationController extends Controller
{
    public function index(Request $request, SimulationScenario $scenarios): View
    {
        [$suppliers, $lastDate] = $scenarios->inputs();
        $form = [];
        foreach (SimulationScenario::FIELDS as $field) {
            $value = $request->old($field);
            $form[$field] = is_scalar($value) ? (string) $value : '';
        }

        return view('simulations.index', [
            'screen' => 'simulations.index',
            'form' => $form,
            'suppliers' => $suppliers,
            'snapshot' => DatabaseSeeder::SNAPSHOT,
            'lastDate' => $lastDate,
            'scenario' => null,
            'scenarioQuery' => [],
            'selectedRun' => null,
            'runs' => SimulationRun::history(),
            'validation' => $request->session()->get('errors')?->getBag('default') ?? new MessageBag,
        ]);
    }

    public function store(Request $request, SimulationScenario $scenarios): RedirectResponse
    {
        [$suppliers, $lastDate] = $scenarios->inputs();
        $input = $request->only(SimulationScenario::FIELDS);
        $validator = $scenarios->validator($input, $suppliers, $lastDate);
        if ($validator->fails()) {
            return redirect()->route('simulations.index')->withErrors($validator)->withInput($input);
        }

        $valid = $validator->validated();
        $supplier = $suppliers[$valid['supplier']];
        SimulationRun::record($supplier, $scenarios->calculate($supplier, $valid));

        return redirect()->route('simulations.index')->with('savedSimulation', true);
    }

    public function destroy(SimulationRun $run): RedirectResponse
    {
        $run->delete();

        return redirect()->route('simulations.index')->with('deletedSimulation', true);
    }
}
