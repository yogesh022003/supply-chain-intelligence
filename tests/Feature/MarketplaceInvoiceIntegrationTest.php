<?php

namespace Tests\Feature;

use App\Jobs\ExtractInvoice;
use App\Jobs\GenerateMarketplaceInvoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Comparison;
use App\Services\InvoiceExtractor;
use App\Services\MarketplaceInvoiceBridge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceInvoiceIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'manager']));
    }

    public function test_recurring_marketplace_deliveries_link_once_with_the_saved_terms(): void
    {
        $this->seed();
        $input = [
            'submission_key' => (string) Str::uuid(), 'supplier' => 'timberworks:primary',
            'quantity' => 100, 'delivery_deadline' => now()->addDays(2)->toDateString(),
            'mode' => 'recurring', 'interval_days' => 7, 'end_date' => now()->addDays(16)->toDateString(),
        ];
        $this->post(route('marketplace.store'), $input)->assertSessionHasNoErrors();
        $this->post(route('marketplace.store'), $input)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('purchase_orders', 3);
        $this->assertDatabaseCount('invoice_purchase_orders', 3);

        foreach (PurchaseOrder::all() as $purchase) {
            $linked = app(MarketplaceInvoiceBridge::class)->link($purchase);
            $this->assertSame($purchase->id, $linked->marketplace_purchase_id);
            $this->assertSame('SCG-PO-'.$purchase->id, $linked->number);
            $this->assertSame(100, $linked->lines[0]['quantity']);
            $this->assertSame('1450.00', $linked->lines[0]['price']);
            $this->assertSame($purchase->total_amount * 100, Comparison::run($linked->lines, [])['ordered']);
        }
        $this->assertDatabaseCount('invoice_purchase_orders', 3);
        $this->get(route('marketplace.orders.index'))->assertOk()->assertSee('See details');
    }

    public function test_staff_reviews_marketplace_invoice_without_changing_purchase_or_inventory(): void
    {
        Queue::fake();
        Storage::fake('local');
        $this->seed();
        $purchase = PurchaseOrder::create([
            'submission_key' => (string) Str::uuid(), 'request_hash' => str_repeat('a', 64),
            'supplier_key' => 'timberworks:primary', 'supplier_name' => 'TimberWorks',
            'material' => 'Timber', 'quantity' => 10, 'unit_price' => 1450,
            'total_amount' => 14500, 'delivery_deadline' => now()->addDays(7),
        ]);
        $original = $purchase->refresh()->getAttributes();
        $stock = DB::table('demo_location_stock')->orderBy('id')->get()->toJson();
        $order = $purchase->invoiceOrder;
        $staff = User::factory()->create();
        $this->get(route('marketplace.orders.show', $purchase))->assertOk()->assertSee('Payment pending');
        $this->actingAs($staff);
        $invoice = $order->invoice()->sole();
        (new GenerateMarketplaceInvoice($invoice->id))->handle();
        $invoice->refresh();
        $billed = $order->lines;
        $billed[0]['price'] = '1450.50';
        $extractor = $this->mock(InvoiceExtractor::class);
        $extractor->shouldReceive('read')->once()->andReturn([
            'data' => ['number' => 'SUPPLIER-001', 'lines' => $billed], 'note' => null,
        ]);
        (new ExtractInvoice($invoice->id))->handle($extractor);
        $invoice->refresh();
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('₹5')->assertSee('Unit price difference');
        $this->post(route('invoices.decide', $invoice), [
            'version' => $invoice->version, 'decision' => 'matched', 'note' => 'Attempted approval',
        ])->assertSessionHasErrors('decision');
        $this->post(route('invoices.decide', $invoice), [
            'version' => $invoice->version, 'decision' => 'flagged', 'note' => 'Supplier billed an extra fifty paise per unit.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('flagged', $invoice->refresh()->status);
        $this->assertSame($original, $purchase->refresh()->getAttributes());
        $this->assertSame($stock, DB::table('demo_location_stock')->orderBy('id')->get()->toJson());
        $this->actingAs(User::factory()->create(['role' => 'manager']))->get(route('marketplace.orders.index'))->assertSee('Payment pending');
    }

    public function test_switcher_keeps_workspaces_separate_and_invoice_files_require_sign_in(): void
    {
        $this->seed();
        $this->get(route('overview'))->assertOk()->assertSee('Switch workspace')->assertSee('Invoice Review');
        $this->post(route('logout'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('invoices.pdf', 1))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
        $this->assertSame('/invoice-review', parse_url(route('dashboard'), PHP_URL_PATH));
        $this->assertSame('/marketplace', parse_url(route('marketplace.index'), PHP_URL_PATH));
    }

    public function test_marketplace_invoice_payment_updates_history_details_and_live_status(): void
    {
        Queue::fake();
        Storage::fake('local');
        $this->seed();
        $input = [
            'submission_key' => (string) Str::uuid(), 'supplier' => 'timberworks:primary',
            'quantity' => 10, 'delivery_deadline' => now()->addDays(7)->toDateString(), 'mode' => 'once',
        ];
        $this->post(route('marketplace.store'), $input)->assertSessionHasNoErrors();
        $this->get(route('marketplace.index'))->assertSee('purchase-confirmation')->assertSee('Order placed')->assertSee('Demo invoice sent');
        $purchase = PurchaseOrder::sole();
        $order = $purchase->invoiceOrder;
        $invoice = $order->invoice;
        $this->assertSame('simulated_supplier', $invoice->submission_source);
        Queue::assertPushed(GenerateMarketplaceInvoice::class, 1);
        (new GenerateMarketplaceInvoice($invoice->id))->handle();
        $invoice->refresh();
        Storage::disk('local')->assertExists($invoice->path);
        $extractor = $this->mock(InvoiceExtractor::class);
        $extractor->shouldReceive('read')->once()->andReturn([
            'data' => ['number' => $invoice->number, 'lines' => $order->lines, 'tax' => 0, 'total' => 14500], 'note' => 'Verified demo extraction.',
        ]);
        (new ExtractInvoice($invoice->id))->handle($extractor);
        $invoice->refresh();
        $staff = User::factory()->create();
        $this->actingAs($staff)->get(route('invoices'))->assertOk()->assertSee($invoice->number);
        $this->post(route('invoices.payment.request', $invoice), [
            'version' => $invoice->version, 'amount' => 14500, 'note' => 'Verified against saved Marketplace terms.',
        ])->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->create(['role' => 'manager']))->get(route('marketplace.orders.index'))->assertSee('Payment pending')->assertSee('See details');
        $this->get(route('marketplace.orders.show', $purchase))->assertSee('Payment pending');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'manager'])->save();
        $this->actingAs($admin)->post(route('admin.payment.record', $invoice), [
            'version' => $invoice->refresh()->version, 'payment_date' => now()->toDateString(), 'reference' => 'BANK-TEST-001',
        ])->assertSessionHasNoErrors();
        $this->assertSame('paid', $invoice->refresh()->status);
        $this->get(route('marketplace.orders.index'))->assertSee('✓ Payment done');
        $this->get(route('marketplace.orders.show', $purchase))->assertSee('✓ Payment done');
        $this->getJson(route('marketplace.orders.statuses', ['ids' => [$purchase->id]]))->assertJsonPath((string) $purchase->id, true);
        $this->post(route('marketplace.store'), $input)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('purchase_orders', 1);
    }

    public function test_invoice_workspace_cannot_create_or_list_purchase_orders(): void
    {
        $this->seed();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'manager'])->save();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertDontSee('New purchase order');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Purchase orders</a>', false);
        $this->get('/invoice-review/orders')->assertNotFound();
        $this->get('/invoice-review/orders/new')->assertNotFound();
        $this->post('/invoice-review/orders', [])->assertNotFound();
        $this->post('/invoice-review/admin/suppliers/1/orders', [])->assertNotFound();
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('invoice_purchase_orders', 0);
    }
}
