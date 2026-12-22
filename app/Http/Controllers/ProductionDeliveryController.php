<?php

namespace App\Http\Controllers;

use App\Models\DeliveryTruck;
use App\Models\ProductionBatch;
use App\Models\ProductionDispatch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductionDeliveryController extends Controller
{
    public function index(): View
    {
        return view('production.delivery', [
            'screen' => 'production.delivery', 'scenarioQuery' => [], 'scenario' => null, 'selectedRun' => null,
            'readyBatches' => ProductionBatch::readyForDispatch()->orderBy('reference')->get(),
            'trucks' => DeliveryTruck::with('partner')->orderBy('code')->get(),
            'warehouses' => ProductionDispatch::WAREHOUSES, 'productPoints' => DeliveryTruck::PRODUCT_POINTS,
            'dispatches' => ProductionDispatch::with('items')->latest('id')->paginate(15),
            'submissionKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'submission_key' => 'required|uuid', 'truck_id' => 'required|integer|exists:delivery_trucks,id',
            'warehouse' => ['required', Rule::in(array_keys(ProductionDispatch::WAREHOUSES))],
            'quantities' => 'required|array|max:100', 'quantities.*' => 'nullable|integer|min:0|max:100000',
        ]);
        $dispatch = ProductionDispatch::place($data);

        return redirect()->route('production.delivery')->with('dispatchedReference', $dispatch->reference);
    }
}
