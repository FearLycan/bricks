<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\RetirementCalendar;

final class RetirementCalendarTest extends Unit
{
    public function testWave(): void
    {
        self::assertSame('07', RetirementCalendar::wave('2027-01-31'));
        self::assertSame('07', RetirementCalendar::wave('2027-07-31'));
        self::assertSame('12', RetirementCalendar::wave('2027-08-01'));
        self::assertSame('12', RetirementCalendar::wave('2027-12-31'));
    }
}
