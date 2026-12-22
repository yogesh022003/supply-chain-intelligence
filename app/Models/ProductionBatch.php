<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductionBatch extends Model
{
    protected $fillable = ['reference', 'product', 'factory', 'quantity', 'status', 'started_on', 'expected_completion_on', 'ready_on', 'snapshot_date'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer', 'started_on' => 'immutable_date', 'expected_completion_on' => 'immutable_date',
            'ready_on' => 'immutable_date', 'snapshot_date' => 'immutable_date', 'dispatched_quantity' => 'integer',
        ];
    }

    public static function factoryData(): array
    {
        $batches = self::whereDate('snapshot_date', DatabaseSeeder::SNAPSHOT)
            ->whereIn('status', ['in_production', 'ready'])->orderBy('reference')->get();
        $inProduction = $batches->where('status', 'in_production')->values();
        $ready = $batches->where('status', 'ready')->filter(fn (self $batch): bool => $batch->available_quantity > 0)->values();

        return [
            'snapshotDate' => CarbonImmutable::parse(DatabaseSeeder::SNAPSHOT),
            'inProduction' => $inProduction, 'ready' => $ready,
            'inProductionUnits' => $inProduction->sum('quantity'), 'readyUnits' => $ready->sum('available_quantity'),
        ];
    }

    public function getAvailableQuantityAttribute(): int
    {
        return max(0, $this->quantity - (int) $this->dispatched_quantity);
    }

    public function scopeReadyForDispatch(Builder $query): void
    {
        $query->whereDate('snapshot_date', DatabaseSeeder::SNAPSHOT)->where('factory', 'Pune Factory')
            ->where('status', 'ready')->whereColumn('dispatched_quantity', '<', 'quantity');
    }
}
