<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SupplyNetwork
{
    public function suppliers(): Collection
    {
        return DB::table('demo_suppliers')->orderBy('name')->get()->keyBy('id');
    }

    public function lastOrderDate(): ?string
    {
        return DB::table('demo_orders')->max('due_date');
    }

    public function orders(string $supplierId): array
    {
        return DB::table('demo_orders')->where('supplier_id', $supplierId)
            ->orderBy('due_date')->orderBy('reference')->get()->all();
    }

    public function warehouses(): Collection
    {
        return DB::table('demo_orders')->distinct()->orderBy('warehouse')->pluck('warehouse');
    }

    public function supplierDetail(mixed $selection, Collection $suppliers, ?object $disruptedSupplier, ?array $scenario): ?array
    {
        if ($selection === null) {
            return null;
        }

        abort_unless(is_string($selection), 404);
        [$id, $role] = array_pad(explode(':', $selection, 2), 2, '');
        $source = $suppliers->get($id);
        abort_unless($source && in_array($role, ['primary', 'alternate'], true), 404);

        $alternate = $role === 'alternate';
        $blocked = ! $alternate && $scenario !== null && $disruptedSupplier?->id === $id;
        $snapshot = CarbonImmutable::parse(DatabaseSeeder::SNAPSHOT);
        $upcoming = [];
        $interval = null;
        if (! $alternate) {
            $offset = $blocked ? (int) $snapshot->diffInDays($scenario['resume']) : 0;
            $interval = $source->receipt_interval;
            $firstReceipt = $snapshot->addDays((int) ceil($offset / $interval) * $interval);
            for ($number = 0; $number < 3; $number++) {
                $upcoming[] = $firstReceipt->addDays($number * $interval)->format('d M Y');
            }
        }

        return [
            'name' => $alternate ? $source->alternate : $source->name,
            'material' => $source->material,
            'role' => $role,
            'unitPrice' => DB::table('demo_supplier_prices')->where('supplier_id', $id)->where('is_alternate', $alternate)->value('unit_price'),
            'blockedThrough' => $blocked ? $scenario['resume']->subDay()->format('d M Y') : null,
            'nextDelivery' => $upcoming[0] ?? null,
            'upcoming' => $upcoming,
            'laterDeliveries' => array_slice($upcoming, 1),
            'interval' => $interval,
            'quantity' => $alternate ? null : $source->receipt_quantity,
            'lead' => $alternate ? $source->alternate_lead : null,
            'capacity' => $alternate ? $source->alternate_capacity : null,
            'receipts' => DB::table('demo_supplier_receipts')->where('supplier_id', $id)->where('is_alternate', $alternate)
                ->orderByDesc('delivered_on')->orderBy('reference')->get(),
        ];
    }

    public function locationDetails(?string $selectedLocation, string $snapshot): array
    {
        $locationStock = collect();
        $factoryUsage = collect();
        $warehouseProducts = collect();

        if ($selectedLocation === 'pune-factory') {
            $locationStock = DB::table('demo_location_stock')->where('snapshot_date', $snapshot)
                ->where('location', 'Pune Factory')->orderBy('material')->get()->groupBy('location');
            $factoryUsage = DB::table('demo_factory_daily_usage')
                ->where('used_on', '<', $snapshot)
                ->where('used_on', '>=', CarbonImmutable::parse($snapshot)->subDays(7)->toDateString())
                ->orderByDesc('used_on')->orderBy('material')->get();
        } elseif ($selectedLocation !== null) {
            $locationName = match ($selectedLocation) {
                'mumbai-warehouse' => 'Mumbai Warehouse',
                'bengaluru-warehouse' => 'Bengaluru Warehouse',
            };
            $locationStock = DB::table('demo_location_stock')->where('snapshot_date', $snapshot)
                ->where('location', $locationName)->orderBy('material')->get()->groupBy('location');
            $sold = DB::table('demo_warehouse_sales')->where('location', $selectedLocation)
                ->where('sold_on', '<', $snapshot)
                ->where('sold_on', '>=', CarbonImmutable::parse($snapshot)->subDays(30)->toDateString())
                ->select('product')->selectRaw('SUM(units) as sold')->groupBy('product');
            $warehouseProducts = DB::table('demo_warehouse_products as stock')
                ->leftJoinSub($sold, 'sales', 'stock.product', '=', 'sales.product')
                ->where('stock.location', $selectedLocation)->where('stock.snapshot_date', $snapshot)
                ->select('stock.product', 'stock.units')->selectRaw('COALESCE(sales.sold, 0) as sold')
                ->orderByDesc('sold')->orderBy('stock.product')->get();
        }

        $salesScale = max(100, (int) ceil($warehouseProducts->max('sold') / 100) * 100);

        return compact('locationStock', 'factoryUsage', 'warehouseProducts', 'salesScale');
    }
}
