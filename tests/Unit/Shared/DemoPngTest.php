<?php

namespace Tests\Unit\Shared;

use App\Modules\Shared\Support\DemoPng;
use PHPUnit\Framework\TestCase;

class DemoPngTest extends TestCase
{
    public function test_gradient_is_valid_png(): void
    {
        $png = DemoPng::gradient(40, 30, 7);

        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
        $info = getimagesizefromstring($png);
        $this->assertSame(40, $info[0]);
        $this->assertSame(30, $info[1]);
        $this->assertSame('image/png', $info['mime']);
    }
}
