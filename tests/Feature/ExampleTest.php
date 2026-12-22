<?php

namespace Tests\Feature;

use App\Http\Controllers\AffectedOrderController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\RecoveryPlanController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\SupplyNetworkController;
use App\Models\SimulationRun;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'manager']));
    }

    public function test_outage_duration_changes_affected_orders(): void
    {
        $this->seed();
        $longRun = $this->saveRun('timberworks', 14);
        $long = $this->get(route('recovery-plans.index', ['run' => $longRun->id]))
            ->assertOk()->assertSee('TimberWorks unavailable for 14 days')
            ->assertSee('Wood calculation')
            ->assertSee('421 needed − 300 available = 121 units to buy.')
            ->assertSee('Why 4 orders are still late')
            ->assertSee('The extra 121 units cover demand through 28 Dec 2026');
        $lateTable = $this->page($long->getContent());
        $rows = $lateTable->query('//div[@aria-label="Orders still late under transfer and purchase"]//tbody/tr');
        $this->assertCount(4, $rows);
        foreach (['SO-2443', 'SO-2444', 'SO-2445', 'SO-2454'] as $index => $reference) {
            $row = $rows->item($index);
            $this->assertSame($reference, $lateTable->evaluate('normalize-space(th)', $row));
            $this->assertSame($index < 3 ? '29 Dec 2026' : '01 Jan 2027', $lateTable->evaluate('normalize-space(td[1])', $row));
            $this->assertSame($index < 3 ? '30 Dec 2026' : '02 Jan 2027', $lateTable->evaluate('normalize-space(td[2])', $row));
            $this->assertSame('1 day', $lateTable->evaluate('normalize-space(td[3])', $row));
        }
        $scenario = $long->viewData('scenario');
        $this->assertSame(180, $scenario['materialBreakdown']['startingStock']);
        $this->assertSame(120, $scenario['materialBreakdown']['reserveStock']);
        $this->assertSame(121, $scenario['materialBreakdown']['purchased']);

        $this->assertGreaterThan(0, $scenario['plans']['wait']['late']);
        $this->assertLessThan($scenario['plans']['wait']['late'], $scenario['plans'][$scenario['recommended']]['late']);
        $this->assertSame($scenario['plans']['wait']['late'], count($scenario['affected']));

        $shortRun = $this->saveRun('timberworks', 1);
        $short = $this->get(route('affected-orders.index', ['run' => $shortRun->id]))
            ->assertOk()->assertSee('All sample orders are expected to meet their deadlines.');
        $this->assertSame('wait', $short->viewData('scenario')['recommended']);
        $this->assertSame(0, $short->viewData('scenario')['materialBreakdown']['shortfall']);

        $legacy = $longRun->snapshot;
        unset($legacy['materialBreakdown']);
        $longRun->update(['snapshot' => $legacy]);
        $this->get(route('recovery-plans.index', ['run' => $longRun->id]))
            ->assertOk()->assertSee('Rerun the scenario')->assertSee('Transfer + purchase');
    }

    public function test_invalid_scenario_does_not_render_results(): void
    {
        $this->seed();

        $this->followingRedirects()->post(route('simulations.store'), [
            'supplier' => 'unknown',
            'start' => '2026-12-14',
            'duration' => 31,
        ])
            ->assertOk()
            ->assertSee('Choose a start date on or after 2026-12-15.')
            ->assertDontSee('Compare recovery plans')
            ->assertViewHas('form', ['supplier' => 'unknown', 'start' => '2026-12-14', 'duration' => '31']);
        $this->assertDatabaseCount('simulation_runs', 0);
    }

    public function test_a_different_supplier_limits_results_to_its_orders(): void
    {
        $this->seed();
        $run = $this->saveRun('alloyline', 12);
        $response = $this->get(route('affected-orders.index', ['run' => $run->id]))
            ->assertOk()->assertSee('AlloyLine unavailable for 12 days');
        $affected = $response->viewData('scenario')['affected'];

        $this->assertNotEmpty($affected);
        foreach ($affected as $row) {
            $this->assertSame('alloyline', $row['order']->supplier_id);
        }
    }

    public function test_workspace_pages_have_distinct_headings_and_active_links(): void
    {
        $this->seed();

        $destinations = [
            'overview' => 'Overview',
            'simulations.index' => 'Disruption simulator',
            'recovery-plans.index' => 'Recovery plans',
            'affected-orders.index' => 'Affected orders',
            'supply-network.index' => 'Supply network',
            'marketplace.index' => 'Marketplace',
        ];

        foreach ($destinations as $routeName => $heading) {
            $url = route($routeName);
            $response = $this->get($url)->assertOk();
            $page = $this->page($response->getContent());

            $this->assertSame($heading, $page->evaluate('normalize-space(//main//h1)'));
            $navigation = '//header//nav[@aria-label="Workspace"]/a';
            $this->assertCount(6, $page->query($navigation));
            $this->assertCount(0, $page->query('//aside//nav[@aria-label="Workspace"]'));
            $active = $page->query($navigation.'[@aria-current="page"]');
            $this->assertCount(1, $active);
            $link = $active->item(0);
            $this->assertInstanceOf(DOMElement::class, $link);
            $this->assertSame(parse_url($url, PHP_URL_PATH), parse_url($link->getAttribute('href'), PHP_URL_PATH));

            $this->assertSame($routeName === 'simulations.index', $page->evaluate('boolean(//main//form[.//select[@name="supplier"]])'));
            $this->assertFalse($page->evaluate('boolean(//main//summary[normalize-space(.)="Review plan"])'));
            $this->assertFalse($page->evaluate('boolean(//main//*[@aria-label="Affected orders table"]//table)'));
        }
    }

    public function test_feature_routes_resolve_to_their_own_controllers(): void
    {
        $expected = [
            'overview' => OverviewController::class,
            'simulations.index' => SimulationController::class,
            'simulations.store' => SimulationController::class,
            'recovery-plans.index' => RecoveryPlanController::class,
            'affected-orders.index' => AffectedOrderController::class,
            'supply-network.index' => SupplyNetworkController::class,
            'marketplace.index' => MarketplaceController::class,
            'marketplace.store' => MarketplaceController::class,
        ];

        foreach ($expected as $name => $controller) {
            $route = app('router')->getRoutes()->getByName($name);
            $action = str_ends_with($name, '.store') ? 'store' : 'index';
            $this->assertSame($controller.'@'.$action, $route->getActionName());
            $this->assertContains($action === 'store' ? 'POST' : 'GET', $route->methods());
        }
    }

    public function test_saving_displays_persistent_history_and_clears_the_input_fields(): void
    {
        $this->seed();

        $emptyForm = ['supplier' => '', 'start' => '', 'duration' => ''];
        $this->get(route('simulations.index'))->assertOk()->assertViewHas('form', $emptyForm);
        $older = $this->saveRun('timberworks', 14);
        $newer = $this->saveRun('alloyline', 12, '2026-12-17');
        $this->get(route('simulations.index'))->assertOk()
            ->assertSee('Simulation saved.')
            ->assertViewHas('form', $emptyForm);

        $this->app['session']->flush();
        $history = $this->get(route('simulations.index'))->assertOk();
        $this->assertSame([$newer->id, $older->id], $history->viewData('runs')->pluck('id')->all());
        $history->assertSee(route('affected-orders.index', ['run' => $newer->id]));
        $this->assertDatabaseCount('simulation_runs', 2);
    }

    public function test_selecting_a_saved_run_preserves_it_across_result_links(): void
    {
        $this->seed();
        $older = $this->saveRun('timberworks', 14);
        $newer = $this->saveRun('alloyline', 12, '2026-12-17');
        $selected = $this->get(route('recovery-plans.index', ['run' => $newer->id]))->assertOk();
        $page = $this->page($selected->getContent());

        foreach (['recovery-plans.index', 'affected-orders.index'] as $routeName) {
            $expectedPath = parse_url(route($routeName), PHP_URL_PATH);
            $link = null;

            foreach ($page->query('//header//nav[@aria-label="Workspace"]/a[@href]') as $candidate) {
                $href = $candidate->getAttribute('href');
                if (parse_url($href, PHP_URL_PATH) === $expectedPath) {
                    $link = $href;
                    break;
                }
            }

            $this->assertNotNull($link, "The header should link to {$expectedPath}.");
            parse_str((string) parse_url($link, PHP_URL_QUERY), $actualQuery);
            $this->assertSame(['run' => (string) $newer->id], $actualQuery);

            $result = $this->get($link)->assertOk();
            $scenario = $result->viewData('scenario');
            $this->assertSame('alloyline', $result->viewData('supplier')->id);
            $this->assertSame('2026-12-17', $scenario['start']->toDateString());
            $this->assertSame(12, $scenario['duration']);
            $this->assertSame([$newer->id, $older->id], $result->viewData('runs')->pluck('id')->all());

            $this->get(route($routeName))->assertOk()->assertViewHas('scenario', null);
            $this->get(route($routeName, ['run' => 999999]))->assertNotFound();
        }
    }

    public function test_saved_results_survive_changes_to_live_sample_data(): void
    {
        $this->seed();
        $run = $this->saveRun('timberworks', 14);
        $expected = $run->snapshot;

        DB::table('demo_suppliers')->where('id', 'timberworks')->update([
            'name' => 'Renamed supplier',
            'alternate' => 'New alternate',
            'opening_stock' => 2000,
        ]);
        DB::table('demo_orders')->where('supplier_id', 'timberworks')->delete();

        $recovery = $this->get(route('recovery-plans.index', ['run' => $run->id]))->assertOk()
            ->assertSee('TimberWorks unavailable for 14 days');
        $this->assertSame($expected['plans'], $recovery->viewData('scenario')['plans']);
        $this->assertSame('GreenTimber Co.', $recovery->viewData('supplier')->alternate);

        $orders = $this->get(route('affected-orders.index', ['run' => $run->id]))->assertOk();
        $this->assertSame(
            array_column(array_column($expected['affected'], 'order'), 'reference'),
            array_map(fn ($row) => $row['order']->reference, $orders->viewData('scenario')['affected']),
        );
    }

    public function test_supply_network_names_the_seeded_facilities_and_connections(): void
    {
        $this->seed();

        $response = $this->get(route('supply-network.index'))->assertOk();
        $page = $this->page($response->getContent());
        $routes = $page->query('//main//h3[normalize-space(.)="Routes by material"]/following-sibling::ul[1]/li');
        $this->assertCount(3, $routes);

        $routeDescriptions = [];
        foreach ($routes as $item) {
            $routeDescriptions[] = $page->evaluate('normalize-space(.)', $item);
        }

        $this->assertContains('Steel fittings: AlloyLine (primary) or Metro Metals (alternate) supplies Pune Factory.', $routeDescriptions);
        $this->assertContains('Timber: TimberWorks (primary, simulated outage) or GreenTimber Co. (alternate) supplies Pune Factory.', $routeDescriptions);
        $this->assertContains('Finished furniture: Pune Factory supplies Bengaluru Warehouse and Mumbai Warehouse.', $routeDescriptions);
    }

    public function test_supply_network_shows_the_selected_supplier_price_and_delivery_schedule(): void
    {
        $this->seed();
        $scenario = ['supplier' => 'timberworks', 'start' => '2026-12-15', 'duration' => 14];

        $primary = $this->get(route('supply-network.index', $scenario + ['detail_supplier' => 'timberworks:primary']))
            ->assertOk()
            ->assertSee('TimberWorks')
            ->assertSee('₹1,450')
            ->assertSee('₹156,600')
            ->assertSee('28 Dec 2026')
            ->assertSee('30 Dec 2026');
        $primaryDetail = $primary->viewData('supplierDetail');
        $this->assertSame('TimberWorks', $primaryDetail['name']);
        $this->assertSame('Timber', $primaryDetail['material']);
        $this->assertSame('primary', strtolower($primaryDetail['role']));
        $this->assertEquals(1450, $primaryDetail['unitPrice']);
        $this->assertSame('28 Dec 2026', $primaryDetail['blockedThrough']);
        $this->assertSame('30 Dec 2026', $primaryDetail['nextDelivery']);
        $this->assertEquals(108, $primaryDetail['quantity']);
        $this->assertSame($scenario, $primary->viewData('scenarioQuery'));

        $alternate = $this->get(route('supply-network.index', $scenario + ['detail_supplier' => 'timberworks:alternate']))
            ->assertOk()
            ->assertSee('GreenTimber Co.')
            ->assertSee('₹1,930')
            ->assertDontSee('Scheduled delivery total');
        $alternateDetail = $alternate->viewData('supplierDetail');
        $this->assertSame('GreenTimber Co.', $alternateDetail['name']);
        $this->assertSame('alternate', strtolower($alternateDetail['role']));
        $this->assertEquals(1930, $alternateDetail['unitPrice']);
        $this->assertNull($alternateDetail['blockedThrough']);
        $this->assertNull($alternateDetail['nextDelivery']);
        $this->assertEquals(4, $alternateDetail['lead']);
        $this->assertEquals(22, $alternateDetail['capacity']);

        $primaryReceipts = $primaryDetail['receipts']->pluck('reference');
        $alternateReceipts = $alternateDetail['receipts']->pluck('reference');
        $this->assertNotEmpty($primaryReceipts);
        $this->assertNotEmpty($alternateReceipts);
        $this->assertEmpty($primaryReceipts->intersect($alternateReceipts));
        $this->assertSame(['timberworks'], $primaryDetail['receipts']->pluck('supplier_id')->unique()->values()->all());
        $this->assertSame(['timberworks'], $alternateDetail['receipts']->pluck('supplier_id')->unique()->values()->all());
        $this->assertTrue($primaryDetail['receipts']->every(fn ($receipt) => ! $receipt->is_alternate));
        $this->assertTrue($alternateDetail['receipts']->every(fn ($receipt) => (bool) $receipt->is_alternate));
        $primary->assertSee($primaryReceipts->first())->assertDontSee($alternateReceipts->first());
        $alternate->assertSee($alternateReceipts->first())->assertDontSee($primaryReceipts->first());
        $page = $this->page($primary->getContent());
        $this->assertCount(1, $page->query('//details[summary="Delivery history" and not(@open)]'));
        $receipt = $primaryDetail['receipts']->first();
        $this->assertSame(
            '₹'.number_format($receipt->units * $receipt->unit_price),
            $page->evaluate('normalize-space(//details//tbody/tr[th="'.$receipt->reference.'"]/td[last()])'),
        );
    }

    public function test_supplier_selection_can_be_closed_and_location_details_are_exclusive(): void
    {
        $this->seed();
        $selected = $this->get(route('supply-network.index', ['detail_supplier' => 'timberworks:primary']))->assertOk();
        $page = $this->page($selected->getContent());
        $active = $page->query('//a[@aria-current="true"]')->item(0);
        $this->assertInstanceOf(DOMElement::class, $active);
        $this->get($active->getAttribute('href'))->assertOk()->assertViewHas('supplierDetail', null);

        $factory = $this->get(route('supply-network.index', ['detail_location' => 'pune-factory']))->assertOk()
            ->assertViewHas('supplierDetail', null)->assertSee('180 units')->assertSee('96 units');
        $usage = $factory->viewData('factoryUsage');
        $this->assertCount(14, $usage);
        $this->assertCount(7, $usage->pluck('used_on')->unique());
        $this->assertEqualsCanonicalizing(['Steel fittings', 'Timber'], $usage->pluck('material')->unique()->all());
        $this->assertSame(220, (int) $usage->where('material', 'Timber')->sum('units'));
        $this->assertSame(154, (int) $usage->where('material', 'Steel fittings')->sum('units'));
        $this->assertTrue($factory->viewData('warehouseProducts')->isEmpty());
        $this->get(route('supply-network.index', ['detail_location' => 'unknown']))->assertNotFound();
    }

    public function test_warehouse_details_show_the_selected_warehouses_finished_stock_and_sales(): void
    {
        $this->seed();
        foreach ([
            'mumbai-warehouse' => ['Chairs', 48, 240],
            'bengaluru-warehouse' => ['Desks', 36, 210],
        ] as $location => [$product, $stock, $sold]) {
            $response = $this->get(route('supply-network.index', ['detail_location' => $location]))->assertOk()
                ->assertViewHas('supplierDetail', null)->assertSee($product);
            $products = $response->viewData('warehouseProducts');
            $this->assertCount(3, $products);
            $this->assertSame($product, $products->first()->product);
            $this->assertSame($stock, (int) $products->first()->units);
            $this->assertSame($sold, (int) $products->first()->sold);
            $this->assertTrue($response->viewData('factoryUsage')->isEmpty());
            $stockByLocation = $response->viewData('locationStock');
            $this->assertCount(1, $stockByLocation);
            $expectedReserves = $location === 'mumbai-warehouse'
                ? ['Timber' => 70, 'Steel fittings' => 40]
                : ['Timber' => 50, 'Steel fittings' => 25];
            $this->assertEquals($expectedReserves, $stockByLocation->first()->pluck('units', 'material')->all());
            $response->assertSee('Raw material reserves');
        }
    }

    public function test_selected_factory_and_warehouse_links_close_their_details(): void
    {
        $this->seed();
        foreach (['pune-factory', 'mumbai-warehouse', 'bengaluru-warehouse'] as $location) {
            $response = $this->get(route('supply-network.index', [
                'supplier' => 'alloyline', 'start' => '2026-12-16', 'duration' => 12,
                'detail_location' => $location,
            ]))->assertOk();
            $page = $this->page($response->getContent());
            $active = $page->query('//a[@aria-current="true" and contains(@class,"network-stock-link")]');
            $this->assertCount(1, $active);
            $url = $active->item(0)->getAttribute('href');
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $this->assertSame(['supplier' => 'alloyline', 'start' => '2026-12-16', 'duration' => '12'], $query);
            $this->get($url)->assertOk()->assertViewHas('selectedLocation', null)
                ->assertDontSee('id="location-details"', false);
        }
    }

    public function test_supply_network_rejects_an_unknown_supplier_detail(): void
    {
        $this->seed();

        $this->get(route('supply-network.index', ['detail_supplier' => 'timberworks:invalid']))
            ->assertNotFound();
    }

    public function test_overview_displays_monthly_usage_and_reconciles_supplier_deals_with_the_chart(): void
    {
        $this->seed();
        DB::table('demo_supplier_deals')->insert([
            ['reference' => 'PO-INSIDE', 'supplier_id' => 'timberworks', 'is_alternate' => false, 'ordered_on' => '2026-12-15', 'units' => 7],
            ['reference' => 'PO-AFTER-CUTOFF', 'supplier_id' => 'timberworks', 'is_alternate' => false, 'ordered_on' => '2026-12-16', 'units' => 1000],
        ]);

        $response = $this->get(route('overview'))->assertOk()
            ->assertSee('Monthly material consumption')
            ->assertSee('PO-INSIDE')
            ->assertDontSee('PO-AFTER-CUTOFF');
        $page = $this->page($response->getContent());

        $this->assertCount(6, $page->query('//ul[@aria-label="Units consumed by month and material"]/li'));
        $this->assertStringContainsString('Timber 448 units', $page->evaluate('normalize-space((//ul[@aria-label="Units consumed by month and material"]/li)[last()])'));
        $this->assertSame('4,802', $page->evaluate('normalize-space(//table[@aria-label="Supplier deal counts and units ordered"]//tr[th="TimberWorks"]/td[2])'));
        $this->assertSame('13', $page->evaluate('normalize-space(//table[@aria-label="Supplier deal counts and units ordered"]//tr[th="TimberWorks"]/td[1])'));
        $this->assertSame('4,802', $page->evaluate('normalize-space(//li[div/span/small="Timber" and contains(div/span,"TimberWorks")]/div/strong)'));
        $this->assertSame('7', $page->evaluate('normalize-space(//tr[th="PO-INSIDE"]/td[last()])'));
    }

    public function test_deleting_a_simulation_removes_only_its_saved_results(): void
    {
        $this->seed();
        $deleted = $this->saveRun('timberworks', 14);
        $remaining = $this->saveRun('alloyline', 7);
        $response = $this->get(route('simulations.index'))->assertOk()->assertSee('Delete simulation #'.$deleted->id)
            ->assertDontSee('window.confirm');
        $page = $this->page($response->getContent());
        $this->assertSame(6, $page->query('//section[contains(@class,"run-history")]//thead//th')->length);
        $this->assertSame(2, $page->query('//td[contains(@class,"run-history-links")]/button[@data-delete-run]')->length);
        $this->assertSame(route('simulations.destroy', $deleted), $page->evaluate('string(//button[@data-delete-run="'.$deleted->id.'"]/@data-delete-url)'));
        $this->assertSame(1, $page->query('//dialog[@id="simulation-delete-dialog" and @aria-describedby="simulation-delete-description"]')->length);
        $this->assertSame(1, $page->query('//button[@id="cancel-simulation-delete" and @autofocus]')->length);

        $this->delete(route('simulations.destroy', $deleted))->assertRedirect(route('simulations.index'));
        $this->assertDatabaseMissing('simulation_runs', ['id' => $deleted->id]);
        $this->assertDatabaseHas('simulation_runs', ['id' => $remaining->id]);
        $this->get(route('simulations.index'))->assertSee('Simulation deleted.')->assertDontSee('Delete simulation #'.$deleted->id);
        foreach (['recovery-plans.index', 'affected-orders.index'] as $route) {
            $this->get(route($route, ['run' => $deleted->id]))->assertNotFound();
            $this->get(route($route, ['run' => $remaining->id]))->assertOk();
        }
        $this->delete(route('simulations.destroy', $deleted))->assertNotFound();
        $this->delete(route('simulations.destroy', $remaining))->assertRedirect(route('simulations.index'));
        $this->get(route('simulations.index'))->assertSee('No simulations yet.');
    }

    private function saveRun(string $supplier, int $duration, string $start = '2026-12-15'): SimulationRun
    {
        $this->post(route('simulations.store'), compact('supplier', 'start', 'duration'))
            ->assertRedirect(route('simulations.index'));

        return SimulationRun::query()->latest('id')->firstOrFail();
    }

    private function page(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);

        return new DOMXPath($dom);
    }
}
