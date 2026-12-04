<?php

namespace Tests\Unit\Engagement;

use App\Modules\Engagement\Enums\FavoriteType;
use App\Modules\Engagement\Enums\ReviewStatus;
use PHPUnit\Framework\TestCase;

class EngagementEnumsTest extends TestCase
{
    public function test_favorite_type_labels(): void
    {
        $this->assertSame('Desain', FavoriteType::Designs->label());
        $this->assertSame('Arsitek', FavoriteType::Architects->label());
        $this->assertSame(FavoriteType::Designs, FavoriteType::from('designs'));
    }

    public function test_review_status_labels_and_badges(): void
    {
        $this->assertSame('Tampil', ReviewStatus::Published->label());
        $this->assertSame('success', ReviewStatus::Published->badgeVariant());
        $this->assertSame('Disembunyikan admin', ReviewStatus::Hidden->label());
        $this->assertSame('danger', ReviewStatus::Hidden->badgeVariant());
    }
}
