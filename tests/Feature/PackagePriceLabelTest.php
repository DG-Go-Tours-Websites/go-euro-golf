<?php

namespace Tests\Feature;

use App\Models\Package;
use PHPUnit\Framework\TestCase;

class PackagePriceLabelTest extends TestCase
{
    private function label(?float $from, ?float $was): string
    {
        return (new Package(['price_from' => $from, 'price_was' => $was, 'currency' => 'EUR']))->priceLabel();
    }

    public function test_from_only_appears_on_the_crossed_out_old_price_of_a_discount(): void
    {
        $this->assertSame('€3,290', $this->label(3290, null));   // no discount: plain price, no "From"
        $this->assertSame('€3,290', $this->label(3290, 3590));   // discount: current price is plain
        $this->assertSame('€3,290', $this->label(3290, 3000));   // entered price not higher: no discount, no "From"
        $this->assertSame('Price on request', $this->label(null, null));

        $was = fn (?float $from, ?float $was) => (new Package(['price_from' => $from, 'price_was' => $was, 'currency' => 'EUR']))->wasLabel();
        $this->assertSame('From €3,590', $was(3290, 3590));
        $this->assertSame('€1,999 per person', (new Package(['price_from' => 1999, 'price_label' => 'per person', 'currency' => 'EUR']))->priceLabel());      // the only place "From" shows
        $this->assertNull($was(3290, null));
        $this->assertNull($was(3290, 3000));
    }
}
