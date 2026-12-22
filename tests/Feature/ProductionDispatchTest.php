<?php

namespace Tests\Feature;

use App\Models\DeliveryPartner;
use App\Models\DeliveryTruck;
use App\Models\ProductionBatch;
use App\Models\ProductionDispatch;
use App\Models\User;
use Database\Seeders\ProductionDeliverySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductionDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'manager']));
        $this->seed();
    }

    public function test_three_partners_have_one_truck_each_and_product_specific_capacities(): void
    {
        $this->seed(ProductionDeliverySeeder::class);
        $this->assertDatabaseCount('delivery_partners', 3);
        $this->assertDatabaseCount('delivery_trucks', 3);
        foreach (DeliveryPartner::with('truck')->get() as $partner) {
            $this->assertNotNull($partner->truck);
            $this->assertNotEmpty($partner->phone);
            $capacity = $partner->truck->capacities();
            $this->assertLessThan($capacity['Desks'], $capacity['Cabinets']);
            $this->assertGreaterThan($capacity['Desks'], $capacity['Chairs']);
        }
        $this->get(route('production.delivery'))->assertOk()->assertSee('BlueRoute Logistics')->assertSee('DP-001')
            ->assertSee('TRK-001')->assertSee('+91 9XXXX 01001')->assertSee('Destination warehouse')->assertSee('Quantity to load');
    }

    public function test_exact_capacity_mixed_load_updates_only_factory_availability(): void
    {
        $stock = DB::table('demo_warehouse_products')->orderBy('location')->orderBy('product')->get()->toJson();
        $input = $this->input();
        $this->post(route('production.dispatch'), $input)->assertRedirect(route('production.delivery'))->assertSessionHasNoErrors();
        $dispatch = ProductionDispatch::with('items')->sole();
        $this->assertSame(120, $dispatch->load_points);
        $this->assertSame(100.0, $dispatch->load_percent);
        $this->assertSame('mumbai-warehouse', $dispatch->warehouse);
        $this->assertSame('DP-001', $dispatch->partner_code);
        $this->assertSame(36, $dispatch->items->sum('quantity'));
        $this->assertSame(6, ProductionBatch::where('reference', 'PRD-006')->sole()->available_quantity);
        $this->assertSame(18, ProductionBatch::where('reference', 'PRD-005')->sole()->available_quantity);
        $factory = $this->get(route('production.factory'))->assertOk();
        $this->assertSame(48, $factory->viewData('readyUnits'));
        $this->assertSame(126, $factory->viewData('inProductionUnits'));
        $this->assertSame($stock, DB::table('demo_warehouse_products')->orderBy('location')->orderBy('product')->get()->toJson());
        $this->assertDatabaseCount('purchase_orders', 0);
        $this->assertDatabaseCount('invoices', 0);
        $this->get(route('production.delivery'))->assertSee($dispatch->reference)->assertSee('Mumbai Warehouse')->assertSee('100%');
        $this->post(route('production.dispatch'), $input)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('production_dispatches', 1);
        $this->assertSame(18, ProductionBatch::where('reference', 'PRD-005')->sole()->available_quantity);
        $changed = $input;
        $changed['warehouse'] = 'bengaluru-warehouse';
        $this->post(route('production.dispatch'), $changed)->assertSessionHasErrors('submission_key');
    }

    public function test_overloaded_unavailable_and_non_ready_batches_cannot_dispatch(): void
    {
        $input = $this->input();
        $chairs = ProductionBatch::where('reference', 'PRD-005')->sole();
        $input['quantities'][$chairs->id] = 31;
        $this->post(route('production.dispatch'), $input)->assertSessionHasErrors('quantities');
        $input = $this->input();
        $input['truck_id'] = DeliveryTruck::where('code', 'TRK-003')->sole()->id;
        $input['quantities'] = [$chairs->id => 49];
        $this->post(route('production.dispatch'), $input)->assertSessionHasErrors('quantities');
        $input['quantities'] = [ProductionBatch::where('reference', 'PRD-001')->sole()->id => 1];
        $this->post(route('production.dispatch'), $input)->assertSessionHasErrors('quantities');
        $input['quantities'] = [99999 => 1];
        $this->post(route('production.dispatch'), $input)->assertSessionHasErrors('quantities');
        $this->assertDatabaseCount('production_dispatches', 0);
        $this->assertSame(0, ProductionBatch::sum('dispatched_quantity'));
    }

    public function test_validation_and_changed_availability_reject_invalid_loads(): void
    {
        $input = $this->input();
        foreach ([['warehouse' => 'unknown'], ['truck_id' => 999999], ['quantities' => []], ['quantities' => [1 => -1]], ['quantities' => [1 => 1.5]], ['quantities' => ['01' => 1]]] as $invalid) {
            $this->post(route('production.dispatch'), array_replace($input, $invalid))->assertSessionHasErrors();
        }
        $chairs = ProductionBatch::where('reference', 'PRD-005')->sole();
        $this->post(route('production.dispatch'), $input)->assertSessionHasNoErrors();
        $input['submission_key'] = (string) Str::uuid();
        $input['quantities'] = [$chairs->id => 30];
        $this->post(route('production.dispatch'), $input)->assertSessionHasErrors('quantities');
        $this->assertDatabaseCount('production_dispatches', 1);
        $this->assertSame(30, $chairs->fresh()->dispatched_quantity);
    }

    public function test_fully_dispatched_batches_disappear_and_saved_terms_do_not_follow_catalog_changes(): void
    {
        $input = $this->input();
        $desks = ProductionBatch::where('reference', 'PRD-004')->sole();
        $input['quantities'] = [$desks->id => 24];
        $input['warehouse'] = 'bengaluru-warehouse';
        $this->post(route('production.dispatch'), $input)->assertSessionHasNoErrors();
        $this->get(route('production.delivery'))->assertDontSee('Quantity of Desks from PRD-004');
        $dispatch = ProductionDispatch::sole();
        $truck = DeliveryTruck::findOrFail($input['truck_id']);
        $truck->update(['capacity_points' => 200]);
        $truck->partner->update(['name' => 'Renamed partner']);
        $this->assertSame(120, $dispatch->refresh()->capacity_points);
        $this->assertSame('BlueRoute Logistics', $dispatch->partner_name);
        $this->assertSame(100.0, $dispatch->load_percent);
        $this->seed(ProductionDeliverySeeder::class);
        $this->assertSame(200, $truck->fresh()->capacity_points);
    }

    public function test_failure_partway_through_saving_rolls_back_the_whole_load(): void
    {
        DB::unprepared("CREATE TRIGGER fail_dispatch_item BEFORE INSERT ON production_dispatch_items BEGIN SELECT RAISE(ABORT, 'dispatch test failure'); END");
        $this->withoutExceptionHandling();
        try {
            $this->post(route('production.dispatch'), $this->input());
            $this->fail('The dispatch item write should have failed.');
        } catch (QueryException $error) {
            $this->assertStringContainsString('dispatch test failure', $error->getMessage());
        }
        $this->assertDatabaseCount('production_dispatches', 0);
        $this->assertDatabaseCount('production_dispatch_items', 0);
        $this->assertSame(0, ProductionBatch::sum('dispatched_quantity'));
    }

    private function input(): array
    {
        return [
            'submission_key' => (string) Str::uuid(), 'truck_id' => DeliveryTruck::where('code', 'TRK-001')->sole()->id,
            'warehouse' => 'mumbai-warehouse', 'quantities' => [
                ProductionBatch::where('reference', 'PRD-006')->sole()->id => 6,
                ProductionBatch::where('reference', 'PRD-005')->sole()->id => 30,
            ],
        ];
    }
}
