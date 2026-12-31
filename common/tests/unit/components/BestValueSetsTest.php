<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\BestValueSets;

final class BestValueSetsTest extends Unit
{
    public function testRank(): void
    {
        $rank = BestValueSets::rank([
            ['id' => '1', 'pieces' => '1000', 'price' => '10000'],
            ['id' => '2', 'pieces' => '500', 'price' => '2500'],
            ['id' => '3', 'pieces' => '300', 'price' => null],
            ['id' => '4', 'pieces' => '2000', 'price' => '10000'],
        ]);

        self::assertSame([4, 2, 1], array_keys($rank['perPiece']));
        self::assertEqualsWithDelta(0.05, $rank['perPiece'][4], 0.0001);
        self::assertEqualsWithDelta(0.2 / 3, $rank['average'], 0.0001);
        self::assertSame(3, $rank['compared']);
    }
}
