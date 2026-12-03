<?php

namespace Tests\Unit\Architect;

use App\Modules\Architect\Enums\VerificationStatus;
use PHPUnit\Framework\TestCase;

class VerificationStatusTest extends TestCase
{
    public function test_labels_are_indonesian(): void
    {
        $this->assertSame('Draf', VerificationStatus::Draft->label());
        $this->assertSame('Menunggu verifikasi', VerificationStatus::Pending->label());
        $this->assertSame('Terverifikasi', VerificationStatus::Verified->label());
        $this->assertSame('Ditolak', VerificationStatus::Rejected->label());
    }

    public function test_pending_profile_is_locked_for_owner(): void
    {
        $this->assertFalse(VerificationStatus::Pending->canBeEditedByOwner());
        $this->assertTrue(VerificationStatus::Draft->canBeEditedByOwner());
        $this->assertTrue(VerificationStatus::Verified->canBeEditedByOwner());
        $this->assertTrue(VerificationStatus::Rejected->canBeEditedByOwner());
    }

    public function test_only_draft_and_rejected_can_be_submitted(): void
    {
        $this->assertTrue(VerificationStatus::Draft->canBeSubmitted());
        $this->assertTrue(VerificationStatus::Rejected->canBeSubmitted());
        $this->assertFalse(VerificationStatus::Pending->canBeSubmitted());
        $this->assertFalse(VerificationStatus::Verified->canBeSubmitted());
    }

    public function test_badge_variants(): void
    {
        $this->assertSame('neutral', VerificationStatus::Draft->badgeVariant());
        $this->assertSame('warning', VerificationStatus::Pending->badgeVariant());
        $this->assertSame('success', VerificationStatus::Verified->badgeVariant());
        $this->assertSame('danger', VerificationStatus::Rejected->badgeVariant());
        $this->assertSame('Menunggu', VerificationStatus::Pending->shortLabel());
    }
}
