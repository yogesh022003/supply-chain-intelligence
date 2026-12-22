<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketplaceOrderController extends Controller
{
    private function workspace(): array
    {
        return ['screen' => 'marketplace.index', 'scenarioQuery' => [], 'selectedRun' => null, 'scenario' => null];
    }

    public function index(): View
    {
        return view('marketplace.history', $this->workspace() + [
            'orders' => PurchaseOrder::with('invoiceOrder.invoice')->latest('id')->paginate(15),
            'schedules' => PurchaseSchedule::withCount('orders')->latest('id')->get(),
        ]);
    }

    public function show(PurchaseOrder $purchase): View
    {
        $purchase->load('invoiceOrder.invoice', 'schedule');

        return view('marketplace.show', $this->workspace() + ['order' => $purchase]);
    }

    public function statuses(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => 'required|array|max:20', 'ids.*' => 'required|integer|min:1']);
        $states = PurchaseOrder::with('invoiceOrder.invoice')->whereKey($data['ids'])->get()
            ->mapWithKeys(fn (PurchaseOrder $order): array => [$order->id => $order->payment_done]);

        return response()->json($states)->header('Cache-Control', 'no-store');
    }
}
