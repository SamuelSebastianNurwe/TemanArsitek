<?php

namespace Tests\Unit\Portfolio;

use App\Modules\Portfolio\Enums\BuildingType;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use PHPUnit\Framework\TestCase;

class PortfolioEnumsTest extends TestCase
{
    public function test_status_labels_and_badges(): void
    {
        $this->assertSame('Menunggu tinjauan', PortfolioStatus::Pending->label());
        $this->assertSame('Menunggu', PortfolioStatus::Pending->shortLabel());
        $this->assertSame('warning', PortfolioStatus::Pending->badgeVariant());
        $this->assertSame('Disetujui', PortfolioStatus::Approved->label());
        $this->assertSame('Disetujui', PortfolioStatus::Approved->shortLabel());
        $this->assertSame('success', PortfolioStatus::Approved->badgeVariant());
        $this->assertSame('Ditolak', PortfolioStatus::Rejected->label());
        $this->assertSame('Ditolak', PortfolioStatus::Rejected->shortLabel());
        $this->assertSame('danger', PortfolioStatus::Rejected->badgeVariant());
    }

    public function test_building_type_options_follow_declaration_order(): void
    {
        $this->assertSame([
            'residential' => 'Rumah tinggal',
            'rental' => 'Hunian sewa',
            'commercial' => 'Komersial',
            'interior' => 'Interior',
            'renovation' => 'Renovasi',
            'other' => 'Lainnya',
        ], BuildingType::options());
    }

    public function test_building_type_label(): void
    {
        $this->assertSame('Renovasi', BuildingType::Renovation->label());
    }
}
