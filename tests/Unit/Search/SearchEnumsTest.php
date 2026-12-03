<?php

namespace Tests\Unit\Search;

use App\Modules\Search\Enums\SearchSort;
use App\Modules\Search\Enums\SearchType;
use PHPUnit\Framework\TestCase;

class SearchEnumsTest extends TestCase
{
    public function test_sort_labels(): void
    {
        $this->assertSame('Terbaru', SearchSort::Newest->label());
        $this->assertSame('Harga termurah', SearchSort::PriceAsc->label());
        $this->assertSame('Harga termahal', SearchSort::PriceDesc->label());
        $this->assertSame('price_desc', SearchSort::PriceDesc->value);
    }

    public function test_type_labels(): void
    {
        $this->assertSame('Desain', SearchType::Designs->label());
        $this->assertSame('Arsitek', SearchType::Architects->label());
    }
}
