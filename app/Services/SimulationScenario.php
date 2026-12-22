<?php

namespace App\Services;

use App\Models\SupplyNetwork;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Validation\Validator as ScenarioValidator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SimulationScenario
{
    public const FIELDS = ['supplier', 'start', 'duration'];

    public function __construct(
        private SupplyNetwork $network,
        private DisruptionSimulator $simulator,
    ) {}

    public function inputs(): array
    {
        $suppliers = $this->network->suppliers();
        $lastDate = $this->network->lastOrderDate();
        abort_if($suppliers->isEmpty() || $lastDate === null, 503, 'Load the sample network with php artisan db:seed.');

        return [$suppliers, $lastDate];
    }

    public function validator(array $input, Collection $suppliers, string $lastDate): ScenarioValidator
    {
        $snapshot = DatabaseSeeder::SNAPSHOT;

        return Validator::make($input, [
            'supplier' => ['bail', 'required', 'string', Rule::in($suppliers->keys()->all())],
            'start' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$snapshot, 'before_or_equal:'.$lastDate],
            'duration' => ['bail', 'required', 'integer', 'between:1,30'],
        ], [
            'start.after_or_equal' => 'Choose a start date on or after '.$snapshot.'.',
            'start.before_or_equal' => 'Choose a start date on or before '.$lastDate.'.',
        ]);
    }

    public function calculate(object $supplier, array $input): array
    {
        return $this->simulator->compare(
            $supplier,
            $this->network->orders($supplier->id),
            CarbonImmutable::parse(DatabaseSeeder::SNAPSHOT),
            CarbonImmutable::parse($input['start']),
            (int) $input['duration'],
        );
    }

    public function preview(array $query, Collection $suppliers, string $lastDate): array
    {
        $defaults = ['supplier' => 'timberworks', 'start' => DatabaseSeeder::SNAPSHOT, 'duration' => 14];
        $validator = $this->validator(array_replace($defaults, $query), $suppliers, $lastDate);
        if ($validator->fails()) {
            return ['supplier' => null, 'scenario' => null, 'scenarioQuery' => []];
        }

        $input = $validator->validated();
        $input['duration'] = (int) $input['duration'];
        $supplier = $suppliers[$input['supplier']];

        return [
            'supplier' => $supplier,
            'scenario' => $this->calculate($supplier, $input),
            'scenarioQuery' => $input,
        ];
    }
}
