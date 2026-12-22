<?php

namespace Tests\Feature;

use App\Models\ProductionBatch;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'manager']));
    }

    public function test_factory_separates_batches_and_reconciles_summary_totals(): void
    {
        $this->seed();
        $response = $this->get(route('production.factory'))->assertOk()->assertSee('Sample production snapshot for 15 Dec 2026')
            ->assertSee('Products in production')->assertSee('Products ready to deliver');
        $this->assertSame(126, $response->viewData('inProductionUnits'));
        $this->assertSame(84, $response->viewData('readyUnits'));
        $this->assertSame(['PRD-001', 'PRD-002', 'PRD-003'], $response->viewData('inProduction')->pluck('reference')->all());
        $this->assertSame(['PRD-004', 'PRD-005', 'PRD-006'], $response->viewData('ready')->pluck('reference')->all());
        $dom = new DOMDocument;
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $page = new DOMXPath($dom);
        $this->assertSame(3, $page->query('//div[@aria-label="Products in production"]//tbody/tr')->length);
        $this->assertSame(3, $page->query('//div[@aria-label="Products ready to deliver"]//tbody/tr')->length);
        $this->assertSame(2, $page->query('//nav[@aria-label="Workspace"]/a')->length);
        $this->assertSame('Factory', $page->evaluate('normalize-space(//nav[@aria-label="Workspace"]/a[@aria-current="page"])'));
        $this->assertSame('Production', $page->evaluate('normalize-space(//nav[@aria-label="Choose workspace"]/a[@aria-current="page"])'));
        $this->assertSame('SCGence', $page->evaluate('normalize-space(//a[@class="wordmark"]//span[@class="wordmark-title"])'));
        $this->assertSame('production', $page->evaluate('normalize-space(//a[@class="wordmark"]//small)'));
    }

    public function test_delivery_handles_no_ready_products_and_has_its_own_active_tab(): void
    {
        $response = $this->get(route('production.delivery'))->assertOk()->assertSee('No products ready to dispatch')
            ->assertDontSee('delivery-tracking')->assertDontSee('Products in production');
        $dom = new DOMDocument;
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $page = new DOMXPath($dom);
        $this->assertSame('Delivery', $page->evaluate('normalize-space(//nav[@aria-label="Workspace"]/a[@aria-current="page"])'));
        $this->assertSame(0, $page->query('//form[@id="production-dispatch-form"]')->length);
    }

    public function test_factory_handles_empty_data_and_seed_is_idempotent(): void
    {
        $this->get(route('production.factory'))->assertOk()
            ->assertSee('No products are in production')->assertSee('No products are ready to deliver');
        $this->seed(ProductionSeeder::class);
        $this->seed(ProductionSeeder::class);
        $this->assertDatabaseCount('production_batches', 6);
        $this->assertSame(210, ProductionBatch::sum('quantity'));
    }

    public function test_production_switcher_is_available_without_altering_scgence_navigation(): void
    {
        $this->seed();
        $response = $this->get(route('overview'))->assertOk()->assertSee(route('production.factory'), false);
        $dom = new DOMDocument;
        $dom->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $page = new DOMXPath($dom);
        $this->assertSame(['SCGence', 'Invoice Review', 'Production'], array_map(fn ($link) => trim($link->textContent), iterator_to_array($page->query('//nav[@aria-label="Choose workspace"]/a'))));
        $this->assertSame('SCGence', $page->evaluate('normalize-space(//nav[@aria-label="Choose workspace"]/a[@aria-current="page"])'));
        $this->assertSame(6, $page->query('//nav[@aria-label="Workspace"]/a')->length);
        $this->post(route('logout'));
        $this->get(route('login'))->assertOk()->assertSee('Sign in')->assertDontSee('Choose workspace');
    }
}
