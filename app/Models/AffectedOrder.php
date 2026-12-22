<?php

namespace App\Models;

class AffectedOrder
{
    public function rows(?array $scenario): array
    {
        return array_map(static function (array $row): array {
            $row['onTime'] = $row['recovered'] !== null && $row['recovered'] <= $row['order']->due_date;

            return $row;
        }, $scenario['affected'] ?? []);
    }
}
