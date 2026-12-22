<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public const SNAPSHOT = '2026-12-15';

    public function run(): void
    {
        DB::transaction(function (): void {
            $suppliers = [
                ['id' => 'timberworks', 'name' => 'TimberWorks', 'material' => 'Timber',
                    'alternate' => 'GreenTimber Co.', 'opening_stock' => 180, 'receipt_interval' => 3,
                    'receipt_quantity' => 108, 'alternate_lead' => 4, 'alternate_capacity' => 22,
                    'alternate_premium' => 480, 'transfer_lead' => 2, 'reserve_stock' => 120, 'transfer_rate' => 110],
                ['id' => 'alloyline', 'name' => 'AlloyLine', 'material' => 'Steel fittings',
                    'alternate' => 'Metro Metals', 'opening_stock' => 96, 'receipt_interval' => 4,
                    'receipt_quantity' => 120, 'alternate_lead' => 3, 'alternate_capacity' => 18,
                    'alternate_premium' => 290, 'transfer_lead' => 1, 'reserve_stock' => 65, 'transfer_rate' => 85],
            ];

            DB::table('demo_suppliers')->upsert($suppliers, ['id']);

            $snapshot = CarbonImmutable::parse(self::SNAPSHOT);
            $orders = [];

            foreach ($suppliers as $index => $supplier) {
                for ($day = 0; $day < 20; $day++) {
                    for ($slot = 0; $slot < 3; $slot++) {
                        $quantity = 8 + (($day + $slot + $index) % 5);
                        $orders[] = [
                            'reference' => sprintf('SO-%04d', 2401 + $index * 100 + $day * 3 + $slot),
                            'supplier_id' => $supplier['id'],
                            'due_date' => $snapshot->addDays($day)->toDateString(),
                            'warehouse' => ($day + $slot) % 3 === 0 ? 'Bengaluru' : 'Mumbai',
                            'quantity' => $quantity,
                            'value' => $quantity * (3700 + $slot * 350),
                        ];
                    }
                }
            }

            DB::table('demo_orders')->upsert($orders, ['reference']);
            $deals = $this->seedOverviewHistory($snapshot);
            $this->seedSupplierDeliveries($snapshot, $deals);

            $stock = [];
            foreach ($suppliers as $supplier) {
                $mumbai = $supplier['id'] === 'timberworks' ? 70 : 40;
                $locations = [
                    'Pune Factory' => $supplier['opening_stock'],
                    'Mumbai Warehouse' => $mumbai,
                    'Bengaluru Warehouse' => $supplier['reserve_stock'] - $mumbai,
                ];
                foreach ($locations as $location => $units) {
                    $stock[] = [
                        'snapshot_date' => $snapshot->toDateString(),
                        'location' => $location,
                        'material' => $supplier['material'],
                        'units' => $units,
                    ];
                }
            }
            DB::table('demo_location_stock')->upsert($stock, ['snapshot_date', 'location', 'material']);
            $this->seedLocationActivity($snapshot);
        });
        $this->call(ProductionSeeder::class);
        $this->call(ProductionDeliverySeeder::class);
    }

    private function seedLocationActivity(CarbonImmutable $snapshot): void
    {
        $usage = [];
        foreach ([
            'Timber' => [30, 32, 29, 35, 31, 30, 33],
            'Steel fittings' => [20, 22, 19, 24, 23, 21, 25],
        ] as $material => $days) {
            foreach ($days as $index => $units) {
                $usage[] = [
                    'used_on' => $snapshot->subDays(7 - $index)->toDateString(),
                    'material' => $material,
                    'units' => $units,
                ];
            }
        }
        DB::table('demo_factory_daily_usage')->upsert($usage, ['used_on', 'material']);

        $products = [];
        $sales = [];
        $warehouses = [
            'mumbai-warehouse' => [
                'Desks' => [24, 150], 'Chairs' => [48, 240], 'Cabinets' => [12, 90],
            ],
            'bengaluru-warehouse' => [
                'Desks' => [36, 210], 'Chairs' => [28, 180], 'Cabinets' => [15, 120],
            ],
        ];
        foreach ($warehouses as $location => $inventory) {
            foreach ($inventory as $product => [$remaining, $sold]) {
                $products[] = [
                    'location' => $location,
                    'product' => $product,
                    'snapshot_date' => $snapshot->toDateString(),
                    'units' => $remaining,
                ];
                for ($day = 0; $day < 30; $day++) {
                    $sales[] = [
                        'location' => $location,
                        'product' => $product,
                        'sold_on' => $snapshot->subDays(30 - $day)->toDateString(),
                        'units' => intdiv($sold, 30) + (int) ($day < $sold % 30),
                    ];
                }
            }
        }
        DB::table('demo_warehouse_products')->upsert($products, ['location', 'product', 'snapshot_date']);
        DB::table('demo_warehouse_sales')->upsert($sales, ['location', 'product', 'sold_on']);
    }

    private function seedOverviewHistory(CarbonImmutable $snapshot): array
    {
        $materials = [
            'timberworks' => [
                'usage' => [765, 890, 812, 975, 1040, 448],
                'primary' => [790, 860, 810, 920, 980, 435],
                'alternate' => [95, 0, 105, 80, 130, 125],
            ],
            'alloyline' => [
                'usage' => [540, 635, 590, 702, 740, 331],
                'primary' => [575, 620, 585, 670, 690, 310],
                'alternate' => [0, 65, 0, 75, 90, 70],
            ],
        ];

        $firstMonth = $snapshot->startOfMonth()->subMonths(5);
        $usage = [];
        $deals = [];

        foreach ($materials as $supplier => $history) {
            foreach ($history['usage'] as $index => $units) {
                $month = $firstMonth->addMonths($index);
                $usage[] = ['month' => $month->toDateString(), 'supplier_id' => $supplier, 'units' => $units];

                $primary = $history['primary'][$index];
                $earlyOrder = intdiv($primary * 55, 100);
                $orders = [
                    ['P1', 4, $earlyOrder, false],
                    ['P2', 11, $primary - $earlyOrder, false],
                    ['A1', 13, $history['alternate'][$index], true],
                ];

                foreach ($orders as [$slot, $day, $quantity, $alternate]) {
                    if ($quantity === 0) {
                        continue;
                    }
                    $deals[] = [
                        'reference' => 'PO-'.$month->format('ym').'-'.strtoupper(substr($supplier, 0, 2)).'-'.$slot,
                        'supplier_id' => $supplier,
                        'is_alternate' => $alternate,
                        'ordered_on' => $month->setDay($day)->toDateString(),
                        'units' => $quantity,
                    ];
                }
            }
        }

        DB::table('demo_monthly_usage')->upsert($usage, ['month', 'supplier_id']);
        DB::table('demo_supplier_deals')->upsert($deals, ['reference']);

        return $deals;
    }

    private function seedSupplierDeliveries(CarbonImmutable $snapshot, array $deals): void
    {
        $terms = [
            'timberworks' => [
                ['unit_price' => 1450, 'delivery_days' => 3],
                ['unit_price' => 1930, 'delivery_days' => 4],
            ],
            'alloyline' => [
                ['unit_price' => 920, 'delivery_days' => 2],
                ['unit_price' => 1210, 'delivery_days' => 3],
            ],
        ];
        $prices = [];
        $receipts = [];

        foreach ($terms as $supplier => $supplierTerms) {
            foreach ($supplierTerms as $alternate => $sourceTerms) {
                $prices[] = [
                    'supplier_id' => $supplier,
                    'is_alternate' => (bool) $alternate,
                    'unit_price' => $sourceTerms['unit_price'],
                ];
            }
        }

        foreach ($deals as $deal) {
            $sourceTerms = $terms[$deal['supplier_id']][(int) $deal['is_alternate']];
            $delivered = CarbonImmutable::parse($deal['ordered_on'])->addDays($sourceTerms['delivery_days']);

            if ($delivered >= $snapshot) {
                continue;
            }

            $receipts[] = [
                'reference' => 'RCV-'.substr($deal['reference'], 3),
                'supplier_id' => $deal['supplier_id'],
                'is_alternate' => $deal['is_alternate'],
                'delivered_on' => $delivered->toDateString(),
                'units' => $deal['units'],
                'unit_price' => $sourceTerms['unit_price'],
            ];
        }

        DB::table('demo_supplier_prices')->upsert($prices, ['supplier_id', 'is_alternate']);
        DB::table('demo_supplier_receipts')->upsert($receipts, ['reference']);
    }
}
