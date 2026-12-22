<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Marketplace
{
    public function suppliers(): Collection
    {
        return DB::table('demo_supplier_prices as prices')
            ->join('demo_suppliers as suppliers', 'suppliers.id', '=', 'prices.supplier_id')
            ->where('prices.unit_price', '>', 0)
            ->select('suppliers.id', 'suppliers.name', 'suppliers.alternate', 'suppliers.material',
                'prices.is_alternate', 'prices.unit_price')
            ->orderBy('suppliers.material')->orderBy('prices.is_alternate')
            ->get()->mapWithKeys(static function (object $supplier): array {
                $role = $supplier->is_alternate ? 'alternate' : 'primary';
                $key = $supplier->id.':'.$role;

                return [$key => [
                    'key' => $key,
                    'name' => $supplier->is_alternate ? $supplier->alternate : $supplier->name,
                    'material' => $supplier->material,
                    'role' => $role,
                    'unitPrice' => (int) $supplier->unit_price,
                ]];
            });
    }

    public function place(array $input, array $supplier): array
    {
        $recurring = $input['mode'] === 'recurring';
        $quantity = (int) $input['quantity'];
        $interval = $recurring ? (int) $input['interval_days'] : 0;
        $end = $recurring ? $input['end_date'] : $input['delivery_deadline'];
        $hash = hash('sha256', json_encode([
            $input['supplier'], $quantity, $input['delivery_deadline'], $interval, $end,
        ], JSON_THROW_ON_ERROR));
        $key = $input['submission_key'];
        $dates = [];
        $first = CarbonImmutable::parse($input['delivery_deadline']);
        $last = CarbonImmutable::parse($end);

        for ($date = $first; $date <= $last; $date = $date->addDays(max(1, $interval))) {
            $dates[] = $date->toDateString();
            if (! $recurring) {
                break;
            }
        }

        try {
            return DB::transaction(function () use ($input, $supplier, $recurring, $quantity, $interval, $end, $hash, $key, $dates): array {
                $existing = $this->previousPurchase($key, $hash);
                if ($existing !== null) {
                    return $existing;
                }

                $terms = [
                    'supplier_key' => $supplier['key'], 'supplier_name' => $supplier['name'],
                    'material' => $supplier['material'], 'quantity' => $quantity,
                    'unit_price' => $supplier['unitPrice'], 'request_hash' => $hash,
                ];
                $schedule = $recurring ? PurchaseSchedule::create($terms + [
                    'submission_key' => $key, 'first_deadline' => $input['delivery_deadline'],
                    'end_date' => $end, 'interval_days' => $interval,
                ]) : null;

                foreach ($dates as $date) {
                    PurchaseOrder::create($terms + [
                        'submission_key' => $schedule ? $key.':'.$date : $key,
                        'purchase_schedule_id' => $schedule?->id,
                        'delivery_deadline' => $date,
                        'total_amount' => $quantity * $supplier['unitPrice'],
                    ]);
                }

                return [
                    'count' => count($dates),
                    'total' => count($dates) * $quantity * $supplier['unitPrice'],
                ];
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            return $this->previousPurchase($key, $hash) ?? throw $exception;
        }
    }

    private function previousPurchase(string $key, string $hash): ?array
    {
        $schedule = PurchaseSchedule::where('submission_key', $key)->first();
        $order = PurchaseOrder::where('submission_key', $key)->first();
        $purchase = $schedule ?? $order;
        if ($purchase === null) {
            return null;
        }
        if ($purchase->request_hash !== $hash) {
            throw ValidationException::withMessages(['submission_key' => 'This purchase form was already submitted. Refresh to start another purchase.']);
        }

        return $schedule
            ? ['count' => $schedule->orders()->count(), 'total' => (int) $schedule->orders()->sum('total_amount')]
            : ['count' => 1, 'total' => $order->total_amount];
    }
}
