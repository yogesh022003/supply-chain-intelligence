<?php

namespace Database\Seeders;

use App\Models\ProductionBatch;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $samples = [
                ['PRD-001', 'Desks', 36, 'in_production', '2026-12-12', '2026-12-18', null],
                ['PRD-002', 'Chairs', 72, 'in_production', '2026-12-13', '2026-12-19', null],
                ['PRD-003', 'Cabinets', 18, 'in_production', '2026-12-14', '2026-12-20', null],
                ['PRD-004', 'Desks', 24, 'ready', '2026-12-09', '2026-12-13', '2026-12-13'],
                ['PRD-005', 'Chairs', 48, 'ready', '2026-12-10', '2026-12-14', '2026-12-14'],
                ['PRD-006', 'Cabinets', 12, 'ready', '2026-12-11', '2026-12-15', '2026-12-15'],
            ];
            foreach ($samples as [$reference, $product, $quantity, $status, $started, $expected, $ready]) {
                ProductionBatch::firstOrCreate(['reference' => $reference], [
                    'product' => $product, 'factory' => 'Pune Factory', 'quantity' => $quantity, 'status' => $status,
                    'started_on' => $started, 'expected_completion_on' => $expected, 'ready_on' => $ready,
                    'snapshot_date' => DatabaseSeeder::SNAPSHOT,
                ]);
            }
        });
    }
}
