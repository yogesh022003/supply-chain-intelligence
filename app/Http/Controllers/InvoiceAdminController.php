<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvoiceAdminController extends Controller
{
    public const QUEUES = [
        'pending' => ['needs_review', 'processing', 'matched', 'flagged'],
        'supplier' => ['awaiting_supplier'],
        'payment' => ['ready_to_pay'],
        'paid' => ['paid'],
    ];

    public const QUEUE_LABELS = [
        'pending' => 'Pending review', 'supplier' => 'Awaiting supplier correction', 'payment' => 'Ready to pay', 'paid' => 'Paid',
    ];

    public function dashboard(Request $request)
    {
        $queue = $request->validate(['queue' => ['nullable', Rule::in(array_keys(self::QUEUES))]])['queue'] ?? 'pending';
        $counts = [];
        foreach (self::QUEUES as $key => $statuses) {
            $counts[$key] = Invoice::whereIn('status', $statuses)->count();
        }
        $invoices = Invoice::with('purchaseOrder.supplier', 'reviewer')->whereIn('status', self::QUEUES[$queue])
            ->prioritizeNewSupplierInvoices()->orderByRaw('case when due_date is null then 1 else 0 end')->orderBy('due_date')->latest('id')->paginate(20)->withQueryString();

        return view('invoice-review.admin.dashboard', compact('queue', 'counts', 'invoices'));
    }

    public function suppliers()
    {
        return view('invoice-review.admin.suppliers', ['suppliers' => Supplier::withCount(['purchaseOrders', 'products'])->orderBy('name')->paginate(20)]);
    }

    public function supplier(Supplier $supplier)
    {
        $products = $supplier->products()->orderBy('description')->get();
        $orders = $supplier->purchaseOrders()->with('invoice')->latest('id')->paginate(15);

        return view('invoice-review.admin.supplier', compact('supplier', 'products', 'orders'));
    }

    public function storeSupplier(Request $request)
    {
        Supplier::create($request->validate([
            'name' => 'required|string|max:150|unique:suppliers',
            'email' => 'nullable|email:rfc|max:254',
        ]));

        return back()->with('notice', 'Supplier added.');
    }

    public function updateSupplier(Request $request, Supplier $supplier)
    {
        $supplier->update($request->validate(['email' => 'nullable|email:rfc|max:254']));

        return back()->with('notice', 'Supplier contact updated.');
    }
}
