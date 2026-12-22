<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\SimulationRun;
use App\Models\Supplier;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_workspaces_require_the_one_shared_login(): void
    {
        foreach (['overview', 'simulations.index', 'marketplace.index', 'production.factory', 'production.delivery', 'dashboard', 'invoices'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->get('/invoice-review/sign-in')->assertRedirect('/login');
        $this->get(route('login'))->assertOk()->assertSee('SCGence')->assertSee('Sign in')->assertDontSee('Choose workspace');
    }

    public function test_roles_land_in_their_own_workspaces_and_cannot_change_role_during_login(): void
    {
        foreach (['manager' => 'overview', 'invoice_team' => 'dashboard', 'production_team' => 'production.factory'] as $role => $home) {
            $user = User::factory()->create(['role' => $role]);
            $this->withSession(['url.intended' => '/invoice-review/admin'])->post(route('login'), [
                'email' => $user->email, 'password' => 'password', 'role' => 'manager',
            ])->assertRedirect(route($home));
            $this->assertAuthenticatedAs($user);
            $this->assertSame($role, $user->fresh()->role);
            $this->get(route('login'))->assertRedirect(route($home));
            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_workspace_access_and_switcher_are_enforced_for_each_role(): void
    {
        $this->seed();
        foreach (['manager', 'invoice_team', 'production_team'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user);
            foreach (['scgence' => 'overview', 'invoice' => 'dashboard', 'production' => 'production.factory'] as $workspace => $route) {
                $response = $this->get(route($route));
                if (! $user->canAccessWorkspace($workspace)) {
                    $response->assertForbidden();

                    continue;
                }
                $response->assertOk();
                $dom = new DOMDocument;
                $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
                $page = new DOMXPath($dom);
                $this->assertSame($role === 'manager' ? 3 : 1, $page->query('//nav[@aria-label="Choose workspace"]/a')->length);
            }
        }
    }

    public function test_invoice_team_can_review_but_cannot_pay_or_dispatch_or_purchase(): void
    {
        $this->seed();
        $user = User::factory()->create(['role' => 'invoice_team']);
        $invoice = $this->invoice();
        $run = SimulationRun::create([
            'supplier_id' => 'timberworks', 'supplier_name' => 'TimberWorks', 'alternate_name' => 'GreenTimber Co.',
            'outage_start' => '2026-12-15', 'duration' => 1, 'snapshot' => [],
        ]);
        $this->actingAs($user)->post(route('invoices.decide', $invoice), [
            'version' => 0, 'decision' => 'matched', 'note' => 'Checked the supplier invoice.',
        ])->assertSessionHasNoErrors();
        $this->get(route('admin.payment.confirm', $invoice))->assertForbidden();
        foreach (['admin.payment.record', 'admin.payment.simulate', 'admin.payment.return'] as $route) {
            $this->post(route($route, $invoice), [])->assertForbidden();
        }
        $this->post(route('marketplace.store'), [])->assertForbidden();
        $this->post(route('production.dispatch'), [])->assertForbidden();
        $this->delete(route('simulations.destroy', $run))->assertForbidden();
        $this->get(route('production.factory'))->assertForbidden();
        $this->assertSame('matched', $invoice->fresh()->status);
    }

    public function test_production_team_cannot_read_invoice_files_or_purchase_and_can_submit_dispatch_form(): void
    {
        $this->seed();
        $user = User::factory()->create(['role' => 'production_team']);
        $invoice = $this->invoice();
        $this->actingAs($user)->get(route('invoices.pdf', $invoice))->assertForbidden();
        $this->get(route('invoices.show', $invoice))->assertForbidden();
        $this->get(route('marketplace.orders.index'))->assertForbidden();
        $this->post(route('invoices.decide', $invoice), [])->assertForbidden();
        $this->post(route('production.dispatch'), [])->assertSessionHasErrors(['submission_key', 'truck_id', 'warehouse', 'quantities']);
    }

    public function test_manager_can_both_review_and_pay(): void
    {
        $this->seed();
        $manager = User::factory()->create(['role' => 'manager']);
        $invoice = $this->invoice();
        $this->actingAs($manager)->post(route('invoices.decide', $invoice), [
            'version' => 0, 'decision' => 'matched', 'note' => 'Manager verified the invoice.',
        ])->assertSessionHasNoErrors();
        $this->post(route('invoices.payment.request', $invoice), ['version' => 1, 'amount' => 1000, 'note' => 'Approved for payment.'])->assertSessionHasNoErrors();
        $this->get(route('admin.payment.confirm', $invoice))->assertOk();
        $this->post(route('admin.payment.simulate', $invoice), ['version' => 2])->assertSessionHasNoErrors();
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_role_migration_preserves_existing_accounts_and_passwords(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);
        $password = $admin->password;
        $migration = require database_path('migrations/2026_12_18_000003_update_workspace_user_roles.php');
        $migration->up();
        $this->assertSame('manager', $admin->fresh()->role);
        $this->assertSame('invoice_team', $staff->fresh()->role);
        $this->assertSame($password, $admin->fresh()->password);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_unknown_roles_cannot_sign_in(): void
    {
        $user = User::factory()->create(['role' => 'unassigned']);
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function invoice(): Invoice
    {
        $supplier = Supplier::firstOrCreate(['name' => 'Role test supplier']);
        $lines = [['code' => 'TIMBER', 'description' => 'Timber', 'quantity' => 1, 'price' => '1000.00']];
        $order = $supplier->purchaseOrders()->create(['number' => 'ROLE-PO-001', 'lines' => $lines]);

        return Invoice::create(['purchase_order_id' => $order->id, 'number' => 'ROLE-INV-001', 'status' => 'needs_review', 'lines' => $lines]);
    }
}
