<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class SimulationRun extends Model
{
    public static function history(): Collection
    {
        return self::query()->latest('id')->get(['id', 'supplier_name', 'outage_start', 'duration', 'created_at']);
    }

    public static function selected(mixed $id): ?self
    {
        if ($id === null || $id === '') {
            return null;
        }

        abort_unless(is_string($id) && ctype_digit($id), 404);

        return self::query()->findOrFail($id);
    }

    public function resultContext(): array
    {
        return [
            'selectedRun' => $this,
            'scenario' => $this->scenario(),
            'supplier' => (object) [
                'id' => $this->supplier_id,
                'name' => $this->supplier_name,
                'alternate' => $this->alternate_name,
            ],
        ];
    }

    protected $fillable = ['supplier_id', 'supplier_name', 'alternate_name', 'outage_start', 'duration', 'snapshot'];

    protected function casts(): array
    {
        return [
            'outage_start' => 'immutable_date',
            'duration' => 'integer',
            'snapshot' => 'array',
        ];
    }

    public static function record(object $supplier, array $scenario): self
    {
        $start = $scenario['start']->toDateString();
        $duration = $scenario['duration'];
        $scenario['resume'] = $scenario['resume']->toDateString();
        unset($scenario['start'], $scenario['duration']);

        return self::create([
            'supplier_id' => $supplier->id,
            'supplier_name' => $supplier->name,
            'alternate_name' => $supplier->alternate,
            'outage_start' => $start,
            'duration' => $duration,
            'snapshot' => $scenario,
        ]);
    }

    public function scenario(): array
    {
        $scenario = $this->snapshot;
        $scenario['start'] = $this->outage_start;
        $scenario['resume'] = CarbonImmutable::parse($scenario['resume']);
        $scenario['duration'] = $this->duration;
        $scenario['affected'] = array_map(static function (array $row): array {
            $row['order'] = (object) $row['order'];

            return $row;
        }, $scenario['affected']);

        return $scenario;
    }
}
