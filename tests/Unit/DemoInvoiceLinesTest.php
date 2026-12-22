<?php

namespace Tests\Unit;

use App\Services\Comparison;
use App\Services\DemoInvoiceLines;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

class DemoInvoiceLinesTest extends TestCase
{
    public static function scenarios(): array
    {
        return [
            'matches' => [1, 10, '100.00', 0],
            'quantity error' => [7, 11, '100.00', 10000],
            'price error' => [3, 10, '110.00', 10000],
            'quantity and price errors' => [5, 11, '110.00', 21000],
        ];
    }

    #[DataProvider('scenarios')]
    public function test_demo_generates_the_expected_billed_amounts(int $seed, int $quantity, string $price, int $difference): void
    {
        $ordered = [['code' => 'CAM-100', 'description' => 'Webcam', 'quantity' => 10, 'price' => '100.00']];
        $billed = DemoInvoiceLines::generate($ordered, new Randomizer(new Mt19937($seed)));
        $comparison = Comparison::run($ordered, $billed);

        $this->assertSame($quantity, $billed[0]['quantity']);
        $this->assertSame($price, $billed[0]['price']);
        $this->assertSame($difference, $comparison['difference']);
        $this->assertSame($difference === 0, $comparison['matches']);
    }

    public function test_billing_errors_stay_within_supported_invoice_limits(): void
    {
        $ordered = [['code' => 'CAM-100', 'description' => 'Webcam', 'quantity' => 1000000, 'price' => '100000000.00']];
        $billed = DemoInvoiceLines::generate($ordered, new Randomizer(new Mt19937(5)));

        $this->assertSame(999999, $billed[0]['quantity']);
        $this->assertSame('99999975.00', $billed[0]['price']);
    }
}
