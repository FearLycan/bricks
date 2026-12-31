<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\LargestSets;

final class LargestSetsTest extends Unit
{
    public function testState(): void
    {
        $state = static fn(?string $launch, ?string $exit, int $year): string => LargestSets::state($launch, $exit, $year, '2026-12-31');

        self::assertSame(LargestSets::UPCOMING, $state('2027-01-01', null, 2027));
        self::assertSame(LargestSets::ON_SALE, $state('2017-10-01', '2026-12-31', 2017));
        self::assertSame(LargestSets::RETIRED, $state('2017-10-01', '2026-12-30', 2017));
        self::assertSame(LargestSets::ON_SALE, $state('2024-08-01', null, 2024));
        self::assertSame(LargestSets::UNKNOWN, $state(null, null, 2008));
    }

    public function testKeyForTheme(): void
    {
        self::assertSame('star-wars', LargestSets::keyForTheme('Star Wars'));
        self::assertSame('marvel', LargestSets::keyForTheme('Marvel Super Heroes'));
        self::assertNull(LargestSets::keyForTheme('Duplo'));
    }
}
