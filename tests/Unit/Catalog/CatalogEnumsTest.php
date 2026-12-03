<?php

namespace Tests\Unit\Catalog;

use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Enums\LocationType;
use App\Modules\Catalog\Enums\ServicePackageType;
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

    public function test_design_status_label_and_badge(): void
    {
        $this->assertSame('Draf', DesignStatus::Draft->label());
        $this->assertSame('Terbit', DesignStatus::Published->label());
        $this->assertSame('Disembunyikan admin', DesignStatus::Hidden->label());
        $this->assertSame('neutral', DesignStatus::Draft->badgeVariant());
        $this->assertSame('success', DesignStatus::Published->badgeVariant());
        $this->assertSame('danger', DesignStatus::Hidden->badgeVariant());
    }

    public function test_architect_choices_exclude_hidden(): void
    {
        $this->assertSame([DesignStatus::Draft, DesignStatus::Published], DesignStatus::architectChoices());
    }

    public function test_service_package_type_labels(): void
    {
        $this->assertSame('Konsultasi berbayar', ServicePackageType::Consultation->label());
        $this->assertSame('Paket proyek', ServicePackageType::Project->label());
    }
}
