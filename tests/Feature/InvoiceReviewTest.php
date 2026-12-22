<?php

namespace Tests\Feature;

use App\Jobs\ExtractInvoice;
use App\Models\Invoice;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InvoiceExtractor;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoiceReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_session_protects_the_workspace(): void
    {
        $staff = User::factory()->create();
        $this->get('/invoice-review/')->assertRedirect(route('login'));
        $this->get('/invoice-review/invoices/1/pdf')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Sign in');
        $this->post('/login', ['email' => $staff->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->get('/invoice-review/')->assertOk()->assertSee('Invoice dashboard');
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_quick_sign_in_only_authenticates_fixed_local_demo_accounts(): void
    {
        $staff = User::factory()->create(['email' => 'staff@invoice.test']);
        $admin = User::factory()->create(['email' => 'admin@invoice.test']);
        $admin->forceFill(['role' => 'manager'])->save();

        config(['invoices.demo_quick_sign_in' => true]);
        $this->post(route('login.demo'), ['role' => 'manager'])->assertNotFound();
        $this->app->instance('env', 'local');
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->post(route('login.demo'), ['role' => 'manager'])->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->post('http://example.test/login/demo', ['role' => 'manager'])->assertNotFound();
        $this->post('http://127.0.0.1:8014/login/demo', ['role' => 'manager'], ['X-Forwarded-For' => '192.0.2.10'])->assertNotFound();

        config(['invoices.demo_quick_sign_in' => false]);
        $this->get(route('login'))->assertDontSee('Demo Manager');
        $this->post(route('login.demo'), ['role' => 'manager'])->assertNotFound();
        config(['invoices.demo_quick_sign_in' => true]);

        $this->get(route('login'))->assertSee('Demo Invoice team')->assertSee('Demo Manager');
        $this->post(route('login.demo'), ['role' => 'invoice_team'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($staff);
        $this->post(route('logout'));
        $this->post(route('login.demo'), ['role' => 'manager'])->assertRedirect(route('overview'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_staff_can_upload_review_flag_and_correct_an_invoice(): void
    {
        Queue::fake();
        Storage::fake('local');
        $staff = User::factory()->create();
        $ordered = [
            ['code' => 'CHG-400', 'description' => 'USB-C charger', 'quantity' => 50, 'price' => '400.00'],
            ['code' => 'CBL-150', 'description' => 'USB-C cable', 'quantity' => 20, 'price' => '150.00'],
        ];
        $supplier = Supplier::create(['name' => 'Apex Components']);
        $order = $supplier->purchaseOrders()->create(['number' => 'PO-0251', 'lines' => $ordered]);
        $this->actingAs($staff);
        $this->get('/invoice-review/invoices/upload')->assertOk()->assertSee('PO-0251');

        $file = UploadedFile::fake()->createWithContent('invoice.pdf', "%PDF-1.4\nsample\n%%EOF");
        $this->post('/invoice-review/invoices', ['purchase_order_id' => $order->id, 'pdf' => $file])->assertSessionHasNoErrors();
        $invoice = Invoice::sole();
        $this->assertSame('processing', $invoice->status);
        Storage::disk('local')->assertExists($invoice->path);
        Queue::assertPushed(ExtractInvoice::class, fn ($job) => $job->invoiceId === $invoice->id);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('Reading the invoice');
        $this->get(route('invoices.pdf', $invoice))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $extracted = $ordered;
        $extracted[0]['quantity'] = 60;
        $extracted[1]['price'] = '175.00';
        $extractor = $this->mock(InvoiceExtractor::class);
        $extractor->shouldReceive('read')->once()->andReturn(['data' => ['number' => 'INV-1042', 'lines' => $extracted], 'note' => null]);
        (new ExtractInvoice($invoice->id))->handle($extractor);
        $invoice->refresh();

        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('₹4,500')->assertSee('Quantity +10');
        $this->post(route('invoices.decide', $invoice), ['version' => $invoice->version, 'decision' => 'matched', 'note' => 'Check'])
            ->assertSessionHasErrors('decision');
        $this->post(route('invoices.decide', $invoice), ['version' => $invoice->version, 'decision' => 'flagged', 'note' => 'Supplier follow-up'])
            ->assertSessionHasNoErrors();
        $this->assertSame('flagged', $invoice->refresh()->status);

        $correction = ['version' => $invoice->version, 'number' => 'INV-1042', 'lines' => $ordered, 'note' => 'Verified against PDF.'];
        $this->post(route('invoices.correct', $invoice), $correction)->assertSessionHasNoErrors();
        $this->post(route('invoices.correct', $invoice), $correction)->assertSessionHasErrors('version');
        $this->assertSame($extracted, $invoice->refresh()->extraction['lines']);
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee('₹0 difference');
        $this->post(route('invoices.decide', $invoice), ['version' => $invoice->version, 'decision' => 'matched', 'note' => 'Verified matching values.'])
            ->assertSessionHasNoErrors();
        $this->assertSame('matched', $invoice->refresh()->status);
        $this->assertDatabaseHas('review_events', ['user_id' => $staff->id, 'action' => 'Marked as matched']);
        $this->get('/invoice-review/history')->assertOk()->assertSee('Verified matching values.');
    }
}
