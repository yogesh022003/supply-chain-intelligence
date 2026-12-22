<?php

namespace App\Http\Controllers;

use App\Models\InvoicePurchaseOrder;
use App\Services\InvoiceIntake;
use Illuminate\Http\Request;

class SupplierInvoiceController extends Controller
{
    public function show(Request $request, InvoicePurchaseOrder $order)
    {
        abort_if(InvoiceIntake::demoEnabled(), 404);
        abort_if($request->user(), 403);
        $order->load('supplier');
        $submitted = $order->invoice()->exists();

        return response()->view('invoice-review.supplier-invoice', compact('order', 'submitted'))->withHeaders([
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function store(Request $request, InvoicePurchaseOrder $order, InvoiceIntake $intake)
    {
        abort_if(InvoiceIntake::demoEnabled(), 404);
        abort_if($request->user(), 403);
        if ($order->invoice()->exists()) {
            return redirect()->to($request->fullUrl());
        }

        $data = $request->validate(['pdf' => 'required|file|mimes:pdf|max:10240']);
        $intake->submit($order, $data['pdf'], 'supplier');

        return redirect()->to($request->fullUrl());
    }
}
