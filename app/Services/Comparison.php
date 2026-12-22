<?php

namespace App\Services;

class Comparison
{
    public static function cents(string|int|float $value): int
    {
        return (int) round((float) $value * 100);
    }

    public static function money(int $cents): string
    {
        return ($cents < 0 ? '−' : '').'₹'.number_format(abs($cents) / 100, $cents % 100 === 0 ? 0 : 2);
    }

    public static function payableTotal(array $details, ?int $billedSubtotal): ?int
    {
        if (isset($details['total'])) {
            return self::cents($details['total']);
        }

        return $billedSubtotal !== null && isset($details['tax'])
            ? $billedSubtotal + self::cents($details['tax'])
            : null;
    }

    public static function run(array $ordered, array $billed, array $extraction = []): array
    {
        $rows = [];
        $used = [];
        $orderedTotal = 0;
        $billedTotal = 0;
        $complete = $billed !== [];
        $issues = $complete ? [] : ['Enter the invoice line items.'];

        foreach ($ordered as $line) {
            $orderedTotal += $line['quantity'] * self::cents($line['price']);
        }

        foreach ($billed as $index => $line) {
            $code = trim($line['code'] ?? '');
            $found = array_keys(array_filter($ordered, fn ($order) => $code !== '' && strcasecmp($code, $order['code']) === 0));
            $match = $line['match'] ?? (count($found) === 1 ? $found[0] : null);
            $order = $match === null ? null : ($ordered[$match] ?? null);
            $quantity = $line['quantity'] ?? null;
            $price = $line['price'] ?? null;
            $notes = [];

            if ($quantity === null || $price === null) {
                $complete = false;
                $notes[] = 'Missing quantity or unit price';
            } else {
                $billedTotal += $quantity * self::cents($price);
            }

            if ($order === null) {
                $notes[] = 'Unmatched invoice item';
            } else {
                if (isset($used[$match])) {
                    $notes[] = 'Multiple invoice rows match this order line';
                }
                $used[$match] = true;
                if ($quantity !== null && (int) $quantity !== (int) $order['quantity']) {
                    $notes[] = sprintf('Quantity %+.0f', $quantity - $order['quantity']);
                }
                if ($price !== null && self::cents($price) !== self::cents($order['price'])) {
                    $notes[] = 'Unit price difference '.self::money(self::cents($price) - self::cents($order['price']));
                }
            }

            $difference = $quantity === null || $price === null ? null : $quantity * self::cents($price)
                - ($order ? $order['quantity'] * self::cents($order['price']) : 0);
            $rows[] = compact('index', 'line', 'order', 'notes', 'difference');
        }
        foreach (array_diff_key($ordered, $used) as $order) {
            $rows[] = ['index' => null, 'line' => null, 'order' => $order, 'notes' => ['Missing from invoice'], 'difference' => -$order['quantity'] * self::cents($order['price'])];
        }

        if (isset($extraction['currency']) && strtoupper($extraction['currency']) !== 'INR') {
            $issues[] = 'The extracted currency differs from INR.';
            $complete = false;
        }
        if ($complete && isset($extraction['subtotal']) && self::cents($extraction['subtotal']) !== $billedTotal) {
            $issues[] = 'Invoice subtotal differs from the sum of the billed lines.';
        }
        if (isset($extraction['subtotal'], $extraction['tax'], $extraction['total'])
            && self::cents($extraction['subtotal']) + self::cents($extraction['tax']) !== self::cents($extraction['total'])) {
            $issues[] = 'Invoice subtotal plus tax differs from its stated total.';
        }

        return [
            'rows' => $rows,
            'issues' => $issues,
            'ordered' => $orderedTotal,
            'billed' => $complete ? $billedTotal : null,
            'difference' => $complete ? $billedTotal - $orderedTotal : null,
            'matches' => $issues === [] && ! array_filter($rows, fn ($row) => $row['notes'] !== []),
        ];
    }
}
