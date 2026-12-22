<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Overview
{
    public function history(Collection $suppliers, CarbonImmutable $cutoff): array
    {
        $firstMonth = $cutoff->startOfMonth()->subMonths(5);
        $from = $firstMonth->toDateString();
        $through = $cutoff->toDateString();
        $usage = DB::table('demo_monthly_usage')
            ->whereBetween('month', [$from, $through])
            ->get();
        $usageByMonth = $usage->groupBy('month');
        $series = $suppliers->sortBy('material')->values();
        $months = [];

        for ($index = 0; $index < 6; $index++) {
            $month = $firstMonth->addMonths($index);
            $usageBySupplier = $usageByMonth->get($month->toDateString(), collect())->pluck('units', 'supplier_id');
            $months[] = [
                'label' => $month->format('M'),
                'partial' => $month->isSameMonth($cutoff) && ! $cutoff->isSameDay($cutoff->endOfMonth()),
                'units' => $series->map(fn ($source) => (int) $usageBySupplier->get($source->id, 0)),
            ];
        }

        $deals = DB::table('demo_supplier_deals')
            ->whereBetween('ordered_on', [$from, $through])
            ->orderByDesc('ordered_on')->orderBy('reference')
            ->get()
            ->map(function ($deal) use ($suppliers) {
                $source = $suppliers->get($deal->supplier_id);
                $deal->supplier = $deal->is_alternate ? $source->alternate : $source->name;
                $deal->material = $source->material;

                return $deal;
            });

        $supplierStats = $deals->groupBy(fn ($deal) => $deal->supplier_id.':'.$deal->is_alternate)
            ->map(fn (Collection $orders) => [
                'name' => $orders->first()->supplier,
                'material' => $orders->first()->material,
                'units' => (int) $orders->sum('units'),
                'dealCount' => $orders->count(),
            ])
            ->sortByDesc('units')
            ->values();

        return [
            'series' => $series,
            'months' => $months,
            'hasUsage' => $usage->isNotEmpty(),
            'maxUsage' => max(1, (int) $usage->max('units')),
            'usageScale' => max(200, (int) ceil($usage->max('units') / 200) * 200),
            'deals' => $deals,
            'supplierStats' => $supplierStats,
            'maxSupplierUnits' => max(1, (int) $supplierStats->max('units')),
            'supplierScale' => max(1000, (int) ceil($supplierStats->max('units') / 1000) * 1000),
            'fromLabel' => $firstMonth->format('M Y'),
            'cutoffLabel' => $cutoff->format('d M Y'),
        ];
    }
}
