<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\PurchaseSchedule;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'manager']));
        $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00'));
        $this->seed();
    }

    public function test_catalog_shows_all_four_suppliers_with_their_materials_and_prices(): void
    {
        $this->get(route('marketplace.index'))->assertOk()
            ->assertSee('TimberWorks')->assertSee('GreenTimber Co.')
            ->assertSee('AlloyLine')->assertSee('Metro Metals')
            ->assertSee('₹1,450')->assertSee('₹1,930')
            ->assertSee('₹920')->assertSee('₹1,210')
            ->assertSee('Steel fittings')
            ->assertSee('Buy materials')->assertSee('Order history');
    }

    public function test_purchase_snapshots_server_price_and_resubmission_creates_only_one_order(): void
    {
        $input = $this->purchaseInput();
        $input['unit_price'] = 1;
        $input['total_amount'] = 1;

        $this->post(route('marketplace.store'), $input)->assertRedirect(route('marketplace.index'));
        $order = PurchaseOrder::firstOrFail();
        $this->assertSame(1450, $order->unit_price);
        $this->assertSame(145000, $order->total_amount);
        $this->assertSame('pending_supplier_confirmation', $order->status);
        $this->assertNull($order->purchase_schedule_id);

        DB::table('demo_supplier_prices')->where('supplier_id', 'timberworks')
            ->where('is_alternate', false)->update(['unit_price' => 1600]);
        $this->post(route('marketplace.store'), $input)->assertRedirect(route('marketplace.index'));
        $this->assertDatabaseCount('purchase_orders', 1);
        $this->assertSame(1450, $order->fresh()->unit_price);
        $this->get(route('marketplace.index'))->assertOk()->assertSee('₹145,000');

        $input['quantity'] = 101;
        $this->from(route('marketplace.index'))->post(route('marketplace.store'), $input)
            ->assertSessionHasErrors('submission_key');
        $this->assertDatabaseCount('purchase_orders', 1);
    }

    public function test_recurring_purchase_creates_exact_dates_through_end_and_no_duplicates(): void
    {
        $input = $this->purchaseInput() + ['interval_days' => 7, 'end_date' => '2027-01-05'];
        $input['mode'] = 'recurring';
        $input['supplier'] = 'timberworks:alternate';
        $input['quantity'] = 25;

        $this->post(route('marketplace.store'), $input)->assertRedirect(route('marketplace.index'));
        $schedule = PurchaseSchedule::firstOrFail();
        $orders = $schedule->orders()->orderBy('delivery_deadline')->get();
        $this->assertSame(['2026-12-20', '2026-12-27', '2027-01-03'],
            $orders->map(fn ($order) => $order->delivery_deadline->toDateString())->all());
        $this->assertSame('GreenTimber Co.', $schedule->supplier_name);
        $this->assertSame(1930, $schedule->unit_price);
        $this->assertSame(144750, $orders->sum('total_amount'));

        $this->post(route('marketplace.store'), $input)->assertRedirect(route('marketplace.index'));
        $this->assertDatabaseCount('purchase_schedules', 1);
        $this->assertDatabaseCount('purchase_orders', 3);
        $this->app['session']->flush();
        $this->get(route('marketplace.orders.index'))->assertOk()->assertSee('Every 7 days')
            ->assertSee('03 Jan 2027')->assertSee('GreenTimber Co.');
    }

    public function test_invalid_purchase_keeps_input_and_does_not_save_any_orders(): void
    {
        $input = $this->purchaseInput();
        $input['supplier'] = 'unlisted';
        $input['quantity'] = -1;
        $input['delivery_deadline'] = '2026-12-15';
        $this->from(route('marketplace.index'))->post(route('marketplace.store'), $input)
            ->assertRedirect(route('marketplace.index'))
            ->assertSessionHasErrors(['supplier', 'quantity', 'delivery_deadline'])
            ->assertSessionHasInput('quantity', -1);
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('purchase_schedules', 0);
    }

    public function test_invalid_recurring_period_is_rejected_before_saving(): void
    {
        $input = $this->purchaseInput() + ['interval_days' => 7, 'end_date' => '2027-12-21'];
        $input['mode'] = 'recurring';
        $this->from(route('marketplace.index'))->post(route('marketplace.store'), $input)
            ->assertSessionHasErrors('end_date');
        $input['end_date'] = '2026-12-19';
        $input['interval_days'] = 0;
        $this->from(route('marketplace.index'))->post(route('marketplace.store'), $input)
            ->assertSessionHasErrors(['interval_days', 'end_date']);
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('purchase_schedules', 0);
    }

    public function test_failure_partway_through_a_schedule_rolls_back_all_its_orders(): void
    {
        DB::statement("CREATE TRIGGER fail_second_purchase BEFORE INSERT ON purchase_orders
            WHEN substr(NEW.delivery_deadline, 1, 10) = '2026-12-27'
            BEGIN SELECT RAISE(ABORT, 'purchase test failure'); END");
        $input = $this->purchaseInput() + ['interval_days' => 7, 'end_date' => '2027-01-05'];
        $input['mode'] = 'recurring';
        $this->withoutExceptionHandling();
        try {
            $this->post(route('marketplace.store'), $input);
            $this->fail('The second purchase should have failed.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('purchase test failure', $exception->getMessage());
        }
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('purchase_schedules', 0);
    }

    private function purchaseInput(): array
    {
        return [
            'submission_key' => (string) Str::uuid(),
            'supplier' => 'timberworks:primary',
            'quantity' => 100,
            'delivery_deadline' => '2026-12-20',
            'mode' => 'once',
        ];
    }
}
