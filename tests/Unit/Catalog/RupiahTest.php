<?php

namespace Tests\Unit\Catalog;

use App\Modules\Catalog\Support\Rupiah;
use PHPUnit\Framework\TestCase;

class RupiahTest extends TestCase
{
    public function test_format(): void
    {
        $this->assertSame('Rp 0', Rupiah::format(0));
        $this->assertSame('Rp 1.500.000', Rupiah::format(1_500_000));
    }

    public function test_range_collapses_to_single_value(): void
    {
        $this->assertSame('Rp 5', Rupiah::range(5, null));
        $this->assertSame('Rp 5', Rupiah::range(5, 5));
    }

    public function test_range_with_distinct_bounds(): void
    {
        $this->assertSame('Rp 5.000.000 – Rp 15.000.000', Rupiah::range(5_000_000, 15_000_000));
    }
}
