<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class DisruptionSimulator
{
    public function compare(object $supplier, array $orders, CarbonImmutable $snapshot, CarbonImmutable $start, int $duration): array
    {
        $resume = $start->addDays($duration);
        $endDate = $resume->toDateString();
        $lastDay = max($endDate, $orders[array_key_last($orders)]->due_date ?? $endDate);
        $horizon = CarbonImmutable::parse($lastDay)->addDays(30);
        $plans = [];

        foreach (['wait', 'alternate', 'transfer'] as $strategy) {
            $plans[$strategy] = $this->run($strategy, $supplier, $orders, $snapshot, $start, $resume, $horizon);
        }

        $recommended = 'wait';
        foreach (['alternate', 'transfer'] as $strategy) {
            $candidate = [$plans[$strategy]['late'], $plans[$strategy]['cost']];
            $current = [$plans[$recommended]['late'], $plans[$recommended]['cost']];
            if ($candidate < $current) {
                $recommended = $strategy;
            }
        }

        $affected = [];
        $byWarehouse = ['Mumbai' => 0, 'Bengaluru' => 0];
        $firstMiss = null;
        $revenue = 0;

        foreach ($orders as $order) {
            $baseline = $plans['wait']['filled'][$order->reference] ?? null;
            if ($baseline !== null && $baseline <= $order->due_date) {
                continue;
            }

            $revenue += $order->value;
            $byWarehouse[$order->warehouse]++;
            if ($firstMiss === null && $order->due_date >= $start->toDateString() && $order->due_date < $endDate) {
                $firstMiss = $order->due_date;
            }
            $affected[] = [
                'order' => $order,
                'baseline' => $baseline,
                'recovered' => $plans[$recommended]['filled'][$order->reference] ?? null,
            ];
        }

        $transfer = $plans['transfer'];
        $available = $transfer['stockAtStart'] + $transfer['transfer'];
        $shortfall = max(0, $transfer['demandAtStart'] - $available);

        return [
            'materialBreakdown' => [
                'material' => $supplier->material,
                'startingStock' => $transfer['stockAtStart'],
                'reserveStock' => $supplier->reserve_stock,
                'transferred' => $transfer['transfer'],
                'available' => $available,
                'needed' => $transfer['demandAtStart'],
                'shortfall' => $shortfall,
                'purchased' => $transfer['purchased'],
                'uncovered' => max(0, $shortfall - $transfer['purchased']),
            ],
            'start' => $start,
            'resume' => $resume,
            'duration' => $duration,
            'runway' => $firstMiss === null ? null : (int) $start->diffInDays(CarbonImmutable::parse($firstMiss)),
            'plans' => $plans,
            'recommended' => $recommended,
            'byWarehouse' => $byWarehouse,
            'affected' => $affected,
            'revenue' => $revenue,
        ];
    }

    private function run(
        string $strategy,
        object $supplier,
        array $orders,
        CarbonImmutable $snapshot,
        CarbonImmutable $start,
        CarbonImmutable $resume,
        CarbonImmutable $horizon,
    ): array {
        $stock = $supplier->opening_stock;
        $remainingOutageDemand = 0;
        $resumeDate = $resume->toDateString();
        foreach ($orders as $order) {
            if ($order->due_date < $resumeDate) {
                $remainingOutageDemand += $order->quantity;
            }
        }

        $transferDate = $start->addDays($supplier->transfer_lead);
        $alternateDate = $start->addDays($supplier->alternate_lead);
        $filled = [];
        $cursor = 0;
        $total = count($orders);
        $late = 0;
        $transfer = 0;
        $purchased = 0;
        $firstPurchase = null;
        $stockAtStart = 0;
        $demandAtStart = 0;

        for ($day = $snapshot, $offset = 0; $day <= $horizon && ($cursor < $total || $day <= $start); $day = $day->addDay(), $offset++) {
            $date = $day->toDateString();
            $outage = $day >= $start && $day < $resume;
            if ($day->equalTo($start)) {
                $stockAtStart = $stock;
                $demandAtStart = $remainingOutageDemand;
            }

            if (! $outage && $offset % $supplier->receipt_interval === 0) {
                $stock += $supplier->receipt_quantity;
            }
            if ($outage && $strategy === 'transfer' && $day->equalTo($transferDate)) {
                $transfer = min($supplier->reserve_stock, max(0, $remainingOutageDemand - $stock));
                $stock += $transfer;
            }
            if ($outage && $strategy !== 'wait' && $day >= $alternateDate) {
                $incoming = min($supplier->alternate_capacity, max(0, $remainingOutageDemand - $stock));
                if ($incoming > 0) {
                    $firstPurchase ??= $date;
                    $purchased += $incoming;
                    $stock += $incoming;
                }
            }

            while ($cursor < $total && $orders[$cursor]->due_date <= $date && $stock >= $orders[$cursor]->quantity) {
                $order = $orders[$cursor++];
                $stock -= $order->quantity;
                if ($order->due_date < $resumeDate) {
                    $remainingOutageDemand -= $order->quantity;
                }
                $filled[$order->reference] = $date;
                $late += (int) ($date > $order->due_date);
            }
        }

        return [
            'filled' => $filled,
            'stockAtStart' => $stockAtStart,
            'demandAtStart' => $demandAtStart,
            'late' => $late + $total - $cursor,
            'cost' => $purchased * $supplier->alternate_premium + $transfer * $supplier->transfer_rate,
            'purchased' => $purchased,
            'firstPurchase' => $firstPurchase,
            'transfer' => $transfer,
            'transferDate' => $transfer > 0 ? $transferDate->toDateString() : null,
        ];
    }
}
