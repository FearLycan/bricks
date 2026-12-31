<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\brickset\BricksetDates;

final class BricksetDatesTest extends Unit
{
    /** @dataProvider cases */
    public function testLaunchDate(array $set, ?string $expected, bool $preorder): void
    {
        self::assertSame($expected, BricksetDates::launchDate($set));
        self::assertSame($preorder, BricksetDates::isPreorderListing($set));
    }

    public static function cases(): array
    {
        $listed = static fn(string $d): array => ['US' => ['dateFirstAvailable' => $d]];

        return [
            'Brickset date wins, even in December' => [['year' => 2027, 'launchDate' => '2026-12-03T00:00:00Z', 'LEGOCom' => $listed('2026-12-02')], '2026-12-03', false],
            'preorder in December is the January wave' => [['year' => 2027, 'LEGOCom' => $listed('2026-12-03T00:00:00Z')], '2027-01-01', true],
            'earlier preorder says nothing' => [['year' => 2027, 'LEGOCom' => $listed('2026-10-10')], null, true],
            'listed in its own year' => [['year' => 2026, 'LEGOCom' => $listed('2026-12-03')], '2026-12-03', false],
            'older set relisted later' => [['year' => 2024, 'LEGOCom' => $listed('2026-03-01')], '2026-03-01', false],
            'no dates' => [['year' => 2027], null, false],
        ];
    }
}
