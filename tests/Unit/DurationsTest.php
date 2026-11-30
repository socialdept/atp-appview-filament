<?php

namespace SocialDept\AtpAppviewFilament\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SocialDept\AtpAppviewFilament\Support\Durations;

class DurationsTest extends TestCase
{
    public function test_minutes_read_as_rough_durations(): void
    {
        $this->assertNull(Durations::minutes(null));
        $this->assertSame('~1 minute', Durations::minutes(0));
        $this->assertSame('~14 minutes', Durations::minutes(14));
        $this->assertSame('~2 hours', Durations::minutes(120));
        $this->assertSame('~2 hours 10 minutes', Durations::minutes(130));
        $this->assertSame('~11 hours', Durations::minutes(675));
        $this->assertSame('~1 hour 1 minute', Durations::minutes(61));
    }
}
