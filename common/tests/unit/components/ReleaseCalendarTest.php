<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\ReleaseCalendar;

class ReleaseCalendarTest extends Unit
{
    private static function set(string $number, string $theme, string $availability = 'Retail'): array
    {
        return ['number' => $number, 'theme' => $theme, 'availability' => $availability];
    }

    public function testTakesOneSetPerThemeAndSkipsGifts(): void
    {
        $sets = [self::set('1', 'City'), self::set('2', 'City'), self::set('3', 'Icons', 'LEGO Gift with Purchase'), self::set('4', 'Icons'), self::set('5', 'Technic')];

        verify(array_column(ReleaseCalendar::pickHighlights('2026-05', $sets, 4), 'number'))->equals(['1', '4', '5']);
    }

    public function testHandPickedSetsComeFirst(): void
    {
        $sets = [self::set('10', 'Art'), self::set('42248', 'Technic'), self::set('11391', 'Icons')];

        verify(array_column(ReleaseCalendar::pickHighlights('2027-01', $sets, 3), 'number'))->equals(['11391', '42248', '10']);
    }
}
