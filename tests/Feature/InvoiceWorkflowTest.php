<?php

namespace Tests\Feature;

use App\Jobs\ExtractInvoice;
use App\Models\Invoice;
use App\Models\InvoicePurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InvoiceExtractor;
use App\Services\InvoicePdf;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Process\ExecutableFinder;
use Tests\TestCase;

class InvoiceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_correction_archives_original_and_checks_revised_invoice(): void
    {
        Queue::fake();
        Storage::fake('local');
        $staff = User::factory()->create();
        $invoice = $this->invoice(billedQuantity: 60);
        Storage::disk('local')->put($invoice->path, 'original supplier PDF');

        $this->actingAs($staff)->get(route('invoices.show', $invoice))->assertOk()->assertSee('Request supplier correction');
        $this->post(route('invoices.payment.request', $invoice), [
            'version' => 0, 'amount' => 24000, 'note' => 'Premature request',
        ])->assertSessionHasErrors('amount');
        $this->post(route('invoices.supplier.draft', $invoice), [
            'version' => 0, 'recipient' => 'supplier@example.test', 'note' => 'Please bill 50 chargers.',
            'expected' => [['quantity' => 50, 'price' => '400.00']],
        ])->assertSessionHasNoErrors();
        $draft = $invoice->supplierCorrections()->sole();
        $this->assertStringContainsString('₹4,000', $draft->body);
        $this->assertNull($draft->sent_at);
        $preview = $this->get(route('invoices.supplier.pdf', [$invoice, $draft->id]));
        $preview->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="proposed-invoice-correction-'.$draft->id.'.pdf"');
        $this->assertStringStartsWith('%PDF-', $preview->getContent());
        $this->get(route('invoices.supplier.pdf', [$invoice, $draft->id, 'download' => 1]))
            ->assertHeader('Content-Disposition', 'attachment; filename="proposed-invoice-correction-'.$draft->id.'.pdf"');
        $this->get(route('invoices.show', $invoice))->assertSee('Preview proposed correction PDF');

        $this->post(route('invoices.supplier.sent', $invoice), ['version' => 1])->assertSessionHasNoErrors();
        $this->assertSame('awaiting_supplier', $invoice->refresh()->status);
        $this->assertNotNull($draft->refresh()->sent_at);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Upload revised invoice');
        $this->post(route('invoices.revisions.upload', $invoice), [
            'version' => 2, 'pdf' => UploadedFile::fake()->createWithContent('revised.pdf', "%PDF-1.4\nsample\n%%EOF"),
        ])->assertSessionHasNoErrors();

        $revision = $invoice->revisions()->sole();
        $this->assertSame(60, $revision->snapshot['lines'][0]['quantity']);
        $this->get(route('invoices.revisions.pdf', [$invoice, $revision->id]))->assertOk();
        $this->assertSame('processing', $invoice->refresh()->status);
        Queue::assertPushed(ExtractInvoice::class, fn ($job) => $job->invoiceId === $invoice->id && $job->invoiceVersion === 3);

        $extractor = $this->mock(InvoiceExtractor::class);
        $extractor->shouldReceive('read')->once()->andReturn([
            'data' => ['number' => 'INV-REVISED', 'lines' => $invoice->purchaseOrder->lines], 'note' => null,
        ]);
        (new ExtractInvoice($invoice->id, 0))->handle($extractor);
        (new ExtractInvoice($invoice->id, 3))->handle($extractor);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('INV-REVISED')->assertSee('Mark reviewed and request payment');
    }

    public function test_admin_queue_authorization_and_payment_state_changes(): void
    {
        $staff = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'manager'])->save();
        $invoice = $this->invoice();

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
        $this->post(route('admin.payment.record', $invoice), [])->assertForbidden();
        $request = ['version' => 0, 'amount' => 20000, 'note' => 'Verified the supplier PDF.'];
        $this->post(route('invoices.payment.request', $invoice), $request)->assertSessionHasNoErrors();
        $this->assertSame('ready_to_pay', $invoice->refresh()->status);
        $this->assertSame($staff->id, $invoice->reviewed_by);

        $this->actingAs($admin)->get(route('admin.dashboard', ['queue' => 'payment']))
            ->assertOk()->assertSee('INV-TEST')->assertSee('₹20,000')->assertSee($staff->name);
        $this->get(route('admin.suppliers'))->assertOk()->assertSee('Apex Components');
        $this->post(route('admin.suppliers'), ['name' => 'Vertex Industries', 'email' => 'sales@example.test'])->assertSessionHasNoErrors();
        $other = Supplier::where('name', 'Vertex Industries')->sole()->purchaseOrders()->create(['number' => 'PO-VERTEX', 'lines' => $invoice->purchaseOrder->lines]);

        $this->post(route('admin.payment.return', $invoice), ['version' => 1, 'note' => 'Please verify the due date.'])
            ->assertSessionHasNoErrors();
        $this->assertSame('needs_review', $invoice->refresh()->status);
        $this->assertNull($invoice->payable_cents);
        $this->actingAs($staff)->get(route('dashboard'))->assertSee('Manager feedback');
        $this->get(route('invoices', ['status' => 'needs_review']))->assertSee('Manager feedback');
        $this->get(route('invoices.show', $invoice))->assertSee('Manager feedback')->assertSee('Please verify the due date.');
        $this->post(route('invoices.payment.request', $invoice), array_replace($request, ['version' => 2]))
            ->assertSessionHasNoErrors();
        $this->get(route('invoices.show', $invoice))->assertDontSee('Manager feedback')->assertSee('Please verify the due date.');

        $payment = ['version' => 3, 'payment_date' => now('Asia/Kolkata')->format('Y-m-d'), 'reference' => 'BANK-123'];
        $this->actingAs($admin)->post(route('admin.payment.record', $invoice), $payment)->assertSessionHasNoErrors();
        $this->assertSame('paid', $invoice->refresh()->status);
        $this->get(route('admin.dashboard', ['queue' => 'paid']))->assertOk()->assertSee('INV-TEST');
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('BANK-123');
        $this->post(route('admin.payment.record', $invoice), $payment)->assertSessionHasErrors('version');
        $this->assertDatabaseCount('review_events', 4);
    }

    public function test_admin_can_simulate_payment_using_the_approved_amount(): void
    {
        $staff = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'manager'])->save();
        $invoice = $this->invoice();
        $this->actingAs($staff)->post(route('invoices.payment.request', $invoice), [
            'version' => 0, 'amount' => 20000, 'note' => 'Verified the supplier PDF.',
        ])->assertSessionHasNoErrors();
        $confirmation = route('admin.payment.confirm', $invoice);
        $payment = route('admin.payment.simulate', $invoice);

        $this->get($confirmation)->assertForbidden();
        $this->post($payment, ['version' => 1])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard', ['queue' => 'payment']))->assertSee('Pay invoice');
        $this->get($confirmation)->assertOk()->assertSee('₹20,000')->assertSee('Apex Components')->assertSee('INV-TEST');
        $this->assertSame('ready_to_pay', $invoice->refresh()->status);

        $this->post($payment, ['version' => 1, 'amount' => 1])->assertRedirect(route('invoices.show', $invoice));
        $this->assertSame('paid', $invoice->refresh()->status);
        $this->assertSame(2000000, $invoice->payable_cents);
        $this->assertSame('simulation', $invoice->payment_method);
        $this->assertStringStartsWith('SIM-', $invoice->payment_reference);
        $this->assertNotNull($invoice->payment_date);
        $this->get(route('admin.dashboard', ['queue' => 'paid']))->assertSee('INV-TEST');
        $this->get(route('invoices.show', $invoice))->assertSee('Simulated payment');
        $this->post($payment, ['version' => 1])->assertSessionHasErrors('version');
        $this->assertDatabaseCount('review_events', 2);
    }

    public function test_staff_can_view_a_supplier_reply_and_use_its_attachment_as_revision(): void
    {
        Queue::fake();
        Storage::fake('local');
        $staff = User::factory()->create();
        $invoice = $this->invoice(billedQuantity: 60);
        $invoice->update(['status' => 'awaiting_supplier']);
        Storage::disk('local')->put($invoice->path, 'original supplier PDF');
        $this->actingAs($staff)->get(route('invoices.show', $invoice))->assertSee('Log supplier reply');
        $this->post(route('invoices.replies.store', $invoice), [
            'sender' => 'billing@example.test', 'received_on' => now('Asia/Kolkata')->toDateString(),
            'message' => 'Please find the corrected invoice attached.',
            'attachment' => UploadedFile::fake()->createWithContent('revised.pdf', "%PDF-1.4\nsample\n%%EOF"),
        ])->assertRedirect(route('invoices.show', $invoice).'#supplier-replies');

        $reply = $invoice->supplierReplies()->sole();
        Storage::disk('local')->assertExists($reply->path);
        $this->assertSame('awaiting_supplier', $invoice->refresh()->status);
        Queue::assertNothingPushed();
        $this->get(route('invoices.show', $invoice))->assertSee('Please find the corrected invoice attached.')
            ->assertSee('Preview attachment')->assertSee('Use as revised invoice');
        $this->get(route('invoices.replies.pdf', [$invoice, $reply->id]))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->post(route('invoices.replies.use', [$invoice, $reply->id]), ['version' => 0])->assertSessionHasNoErrors();
        $this->assertSame($reply->path, $invoice->refresh()->path);
        $this->assertSame('processing', $invoice->status);
        $this->assertNotNull($reply->refresh()->used_at);
        $this->assertSame('invoices/test.pdf', $invoice->revisions()->sole()->snapshot['path']);
        Queue::assertPushed(ExtractInvoice::class, 1);
        $this->get(route('invoices.show', $invoice))->assertSee('Used as revised invoice');

        $this->post(route('invoices.replies.use', [$invoice, $reply->id]), ['version' => 0])->assertSessionHasErrors('version');
        Queue::assertPushed(ExtractInvoice::class, 1);
    }

    public function test_local_demo_can_generate_one_simulated_reply_with_a_revised_pdf(): void
    {
        Queue::fake();
        Storage::fake('local');
        $staff = User::factory()->create();
        $invoice = $this->invoice(billedQuantity: 60);
        $this->actingAs($staff)->post(route('invoices.supplier.draft', $invoice), [
            'version' => 0, 'recipient' => 'supplier@example.test', 'note' => 'Please bill 50 chargers.',
            'expected' => [['quantity' => 50, 'price' => '400.00']],
        ])->assertSessionHasNoErrors();
        $endpoint = route('invoices.replies.simulate', $invoice);
        $this->post($endpoint, ['version' => 1])->assertNotFound();
        $this->post(route('invoices.supplier.sent', $invoice), ['version' => 1])->assertSessionHasNoErrors();

        $this->app->instance('env', 'local');
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->get(route('invoices.show', $invoice))->assertSee('Simulate supplier reply');
        $this->post($endpoint, ['version' => 2])->assertRedirect(route('invoices.show', $invoice).'#supplier-replies');
        $reply = $invoice->supplierReplies()->sole();
        $this->assertNotNull($reply->simulated_for_correction_id);
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($reply->path));
        $this->assertSame('awaiting_supplier', $invoice->refresh()->status);
        Queue::assertNothingPushed();
        $this->get(route('invoices.show', $invoice))->assertSee('Simulated reply')->assertSee('Use as revised invoice')
            ->assertDontSee('Simulate supplier reply');
        $this->post($endpoint, ['version' => 3])->assertSessionHasErrors('reply');
        $this->post(route('invoices.replies.use', [$invoice, $reply->id]), ['version' => 3])->assertSessionHasNoErrors();
        Queue::assertPushed(ExtractInvoice::class, 1);
    }

    public function test_suppliers_submit_using_a_signed_order_link_and_staff_see_the_new_invoice(): void
    {
        Queue::fake();
        Storage::fake('local');
        $staff = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'manager'])->save();
        $supplier = Supplier::create(['name' => 'Portal supplier']);
        $order = $supplier->purchaseOrders()->create(['number' => 'PO-PORTAL', 'lines' => [], 'intake_started_at' => now()]);
        $link = URL::temporarySignedRoute('supplier.invoice.show', now()->addDay(), $order);

        $this->actingAs($admin)->get(route('invoices.upload'))->assertOk();
        $this->post(route('invoices'), [])->assertSessionHasErrors();
        $this->get(route('invoices'))->assertSee('Upload invoice');
        $this->post($link, [])->assertForbidden();
        $this->post(route('logout'));

        $this->get(route('supplier.invoice.show', $order))->assertForbidden();
        $this->get($link)->assertOk()->assertSee('PO-PORTAL')->assertSee('Submit invoice');
        $file = UploadedFile::fake()->createWithContent('supplied.pdf', "%PDF-1.4\nsample\n%%EOF");
        $this->post($link, ['pdf' => $file])->assertRedirect($link);
        $this->get($link)->assertOk()->assertSee('Invoice received');
        $this->post($link, ['pdf' => $file])->assertRedirect($link);
        $invoice = $order->invoice()->sole();
        $this->assertSame('supplier', $invoice->submission_source);
        $this->assertSame('processing', $invoice->status);
        $this->assertNull($invoice->review_opened_at);
        Queue::assertPushed(ExtractInvoice::class, 1);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('intake-new', false);
        $this->get(route('invoices'))->assertSee('intake-new', false);
        $this->assertNull($invoice->refresh()->review_opened_at);
        $this->actingAs($staff)->get(route('invoices'))->assertSee('intake-new', false);
        $this->get(route('invoices.show', $invoice), ['Sec-Purpose' => 'prefetch'])->assertOk();
        $this->assertNull($invoice->refresh()->review_opened_at);
        $this->actingAs($admin)->get(route('invoices.show', $invoice))->assertOk()->assertSee('Submitted by the supplier')->assertDontSee('Upload invoice');
        $this->assertNotNull($invoice->refresh()->review_opened_at);
        $this->get(route('admin.dashboard'))->assertDontSee('intake-new', false);
        $this->actingAs($staff)->get(route('invoices'))->assertDontSee('intake-new', false);
    }

    public function test_payment_amount_includes_tax_when_the_invoice_has_no_printed_total(): void
    {
        $staff = User::factory()->create();
        $invoice = $this->invoice();
        $invoice->update(['extraction' => ['subtotal' => 20000, 'tax' => 3600]]);
        $endpoint = route('invoices.payment.request', $invoice);
        $request = ['version' => 0, 'note' => 'Verified the subtotal and tax.', 'amount' => '20000.00'];

        $this->actingAs($staff)->get(route('invoices.show', $invoice))->assertSee('value="23600.00"', false);
        $this->post($endpoint, $request)->assertSessionHasErrors('amount');
        $this->assertSame('needs_review', $invoice->refresh()->status);
        $this->post($endpoint, array_replace($request, ['amount' => '23600.00']))->assertSessionHasNoErrors();

        $this->assertSame('ready_to_pay', $invoice->refresh()->status);
        $this->assertSame(2360000, $invoice->payable_cents);
    }

    public function test_local_extraction_reads_a_wrapped_description_from_a_generated_pdf(): void
    {
        $command = (new ExecutableFinder)->find('pdftotext');
        if (! $command) {
            $this->markTestSkipped('Poppler pdftotext is required for this test.');
        }

        Storage::fake('local');
        config(['invoices.pdf_text_command' => $command, 'invoices.openai_key' => null]);
        $invoice = $this->invoice();
        $order = $invoice->purchaseOrder;
        $longDescription = trim(str_repeat('Long readable product description ', 7));
        $order->lines = [
            ['code' => 'LONG-ITEM', 'description' => $longDescription, 'quantity' => 2, 'price' => '100.00'],
            ['code' => 'NEXT-ITEM', 'description' => 'Next item', 'quantity' => 5, 'price' => '45.00'],
        ];
        $pdf = InvoicePdf::render('invoice-review.pdf.simulated-supplier-revision', ['order' => $order, 'number' => 'WRAP-CHECK']);
        Storage::disk('local')->put('wrapped.pdf', $pdf);

        $result = app(InvoiceExtractor::class)->read(Storage::disk('local')->path('wrapped.pdf'));

        $this->assertSame('WRAP-CHECK', $result['data']['number']);
        $this->assertSame(array_map(fn ($line) => $line + ['page' => 1], $order->lines), $result['data']['lines']);
    }

    private function invoice(int $billedQuantity = 50): Invoice
    {
        $supplier = Supplier::create(['name' => 'Apex Components']);
        $line = ['code' => 'CHG-400', 'description' => 'USB-C charger', 'quantity' => 50, 'price' => '400.00'];
        $order = InvoicePurchaseOrder::create(['number' => 'PO-TEST', 'supplier_id' => $supplier->id, 'lines' => [$line]]);

        return Invoice::create([
            'purchase_order_id' => $order->id, 'number' => 'INV-TEST', 'status' => 'needs_review', 'path' => 'invoices/test.pdf',
            'lines' => [array_replace($line, ['quantity' => $billedQuantity])],
        ]);
    }
}
