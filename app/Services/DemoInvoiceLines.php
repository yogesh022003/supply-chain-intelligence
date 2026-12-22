<?php

namespace App\Services;

use Random\Randomizer;

class DemoInvoiceLines
{
    public static function generate(array $orderedLines, Randomizer $random): array
    {
        if ($orderedLines === []) {
            return [];
        }

        $scenario = $random->getInt(0, 5);
        if ($scenario < 3) {
            return $orderedLines;
        }

        [$index] = $random->pickArrayKeys($orderedLines, 1);
        $line = $orderedLines[$index];

        if ($scenario === 3 || $scenario === 5) {
            $line['quantity'] = $line['quantity'] < 1000000 ? $line['quantity'] + 1 : $line['quantity'] - 1;
        }
        if ($scenario === 4 || $scenario === 5) {
            $price = Comparison::cents($line['price']);
            $adjustment = max(100, min(2500, (int) round($price * 0.1)));
            $billedPrice = $price + $adjustment <= 10000000000 ? $price + $adjustment : $price - $adjustment;
            $line['price'] = number_format($billedPrice / 100, 2, '.', '');
        }

        $orderedLines[$index] = $line;

        return $orderedLines;
    }
}
