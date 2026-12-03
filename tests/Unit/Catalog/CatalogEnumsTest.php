<?php

namespace Tests\Unit\Catalog;

use App\Modules\Catalog\Enums\LocationType;
use PHPUnit\Framework\TestCase;

class CatalogEnumsTest extends TestCase
{
    public function test_location_type_labels(): void
    {
        $this->assertSame('Kota', LocationType::City->label());
        $this->assertSame('Kabupaten', LocationType::Regency->label());
        $this->assertSame('kota', LocationType::City->value);
        $this->assertSame('kabupaten', LocationType::Regency->value);
    }
}
