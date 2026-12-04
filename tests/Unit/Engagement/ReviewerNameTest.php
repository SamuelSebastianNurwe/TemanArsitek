<?php

namespace Tests\Unit\Engagement;

use App\Modules\Engagement\Support\ReviewerName;
use PHPUnit\Framework\TestCase;

class ReviewerNameTest extends TestCase
{
    public function test_three_words_use_first_word_and_last_initial(): void
    {
        $this->assertSame('Budi W.', ReviewerName::short('Budi Santoso Wijaya'));
    }

    public function test_two_words(): void
    {
        $this->assertSame('Budi S.', ReviewerName::short('Budi santoso'));
    }

    public function test_single_word_stays_whole(): void
    {
        $this->assertSame('Rina', ReviewerName::short('Rina'));
    }

    public function test_extra_spaces_are_ignored(): void
    {
        $this->assertSame('Budi S.', ReviewerName::short("  Budi   Santoso \t"));
    }
}
