<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductionDispatch extends Model
{
    public const WAREHOUSES = ['mumbai-warehouse' => 'Mumbai Warehouse', 'bengaluru-warehouse' => 'Bengaluru Warehouse'];

    protected $fillable = ['submission_key', 'request_hash', 'delivery_truck_id', 'partner_code', 'partner_name', 'partner_phone', 'truck_code', 'warehouse', 'capacity_points', 'load_points'];

    protected function casts(): array
    {
        return ['capacity_points' => 'integer', 'load_points' => 'integer'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductionDispatchItem::class);
    }

    public function getReferenceAttribute(): string
    {
        return 'DSP-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getLoadPercentAttribute(): float
    {
        return round($this->load_points / $this->capacity_points * 100, 1);
    }

    public static function place(array $data): self
    {
        $quantities = array_map('intval', array_filter($data['quantities'], fn ($quantity) => (int) $quantity > 0));
        foreach (array_keys($quantities) as $id) {
            if (! ctype_digit((string) $id) || (int) $id < 1 || (string) (int) $id !== (string) $id) {
                throw ValidationException::withMessages(['quantities' => 'Select products from the ready batches.']);
            }
        }
        if ($quantities === []) {
            throw ValidationException::withMessages(['quantities' => 'Enter a quantity for at least one ready product.']);
        }
        ksort($quantities, SORT_NUMERIC);
        $hash = hash('sha256', json_encode([(int) $data['truck_id'], $data['warehouse'], $quantities], JSON_THROW_ON_ERROR));
        $key = $data['submission_key'];
        try {
            return DB::transaction(function () use ($data, $quantities, $hash, $key): self {
                if ($existing = self::previous($key, $hash)) {
                    return $existing;
                }
                $truck = DeliveryTruck::with('partner')->find($data['truck_id']);
                if (! $truck || ! $truck->partner || $truck->capacity_points < 1) {
                    throw ValidationException::withMessages(['truck_id' => 'Choose an available delivery partner and truck.']);
                }
                $batches = ProductionBatch::readyForDispatch()->whereKey(array_keys($quantities))->orderBy('id')->lockForUpdate()->get();
                if ($batches->count() !== count($quantities)) {
                    throw ValidationException::withMessages(['quantities' => 'A selected batch is no longer ready. Refresh quantities and try again.']);
                }
                $load = 0;
                foreach ($batches as $batch) {
                    $points = DeliveryTruck::PRODUCT_POINTS[$batch->product] ?? null;
                    if (! $points || $quantities[$batch->id] > $batch->available_quantity) {
                        throw ValidationException::withMessages(['quantities' => 'The requested quantity is unavailable for '.$batch->reference.'.']);
                    }
                    $load += $quantities[$batch->id] * $points;
                }
                if ($load > $truck->capacity_points) {
                    throw ValidationException::withMessages(['quantities' => 'This mixed load exceeds the selected truck capacity. Reduce quantities or choose a larger truck.']);
                }
                $dispatch = self::create([
                    'submission_key' => $key, 'request_hash' => $hash, 'delivery_truck_id' => $truck->id,
                    'partner_code' => $truck->partner->code, 'partner_name' => $truck->partner->name,
                    'partner_phone' => $truck->partner->phone, 'truck_code' => $truck->code,
                    'warehouse' => $data['warehouse'], 'capacity_points' => $truck->capacity_points, 'load_points' => $load,
                ]);
                foreach ($batches as $batch) {
                    $quantity = $quantities[$batch->id];
                    $updated = ProductionBatch::whereKey($batch->id)->whereRaw('quantity - dispatched_quantity >= ?', [$quantity])
                        ->increment('dispatched_quantity', $quantity);
                    if (! $updated) {
                        throw ValidationException::withMessages(['quantities' => 'Ready quantities changed. Refresh before dispatching.']);
                    }
                    $dispatch->items()->create([
                        'production_batch_id' => $batch->id, 'batch_reference' => $batch->reference,
                        'product' => $batch->product, 'quantity' => $quantity, 'points_per_unit' => DeliveryTruck::PRODUCT_POINTS[$batch->product],
                    ]);
                }

                return $dispatch;
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            return self::previous($key, $hash) ?? throw $error;
        }
    }

    private static function previous(string $key, string $hash): ?self
    {
        $existing = self::where('submission_key', $key)->first();
        if ($existing && $existing->request_hash !== $hash) {
            throw ValidationException::withMessages(['submission_key' => 'This dispatch form was already submitted with different details. Refresh to create a new load.']);
        }

        return $existing;
    }
}
