<?php

namespace App\Models;

use Carbon\CarbonImmutable;

class RecoveryPlan
{
    public function presentation(?array $scenario): array
    {
        $breakdown = $scenario['materialBreakdown'] ?? null;
        $transferFulfillment = $scenario['plans']['transfer']['filled'] ?? [];
        $lateOrders = collect($scenario['affected'] ?? [])
            ->map(static fn (array $row): array => [
                'order' => $row['order'],
                'fulfilled' => $transferFulfillment[$row['order']->reference] ?? null,
            ])
            ->filter(static fn (array $row): bool => $row['fulfilled'] === null || $row['fulfilled'] > $row['order']->due_date)
            ->map(static function (array $row): array {
                $row['delay'] = $row['fulfilled'] === null ? null
                    : (int) CarbonImmutable::parse($row['order']->due_date)->diffInDays($row['fulfilled']);

                return $row;
            });

        return [
            'breakdown' => $breakdown,
            'lateOrders' => $lateOrders,
            'lateOrdersAfterOutage' => $scenario !== null && $lateOrders->every(
                fn (array $row) => $row['order']->due_date >= $scenario['resume']->toDateString(),
            ),
            'planInfo' => [
                'wait' => ['Wait for supplier', 'Resume normal supply after the outage.'],
                'alternate' => ['Alternate supplier', 'Buy from a backup supplier within its available capacity.'],
                'transfer' => ['Transfer + purchase', 'Move reserve stock and buy the remaining shortfall.'],
            ],
        ];
    }
}
