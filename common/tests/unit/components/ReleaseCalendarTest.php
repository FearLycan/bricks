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

    public function testBannerMonthLooksAheadAfterThe20thAndSkipsSmallMonths(): void
    {
        $months = ['2027-01' => ['count' => 114], '2027-02' => ['count' => 12], '2027-03' => ['count' => 25]];

        verify(ReleaseCalendar::chooseFeatured($months, '2027-01', '2027-03', 20))->equals('2027-01');
        verify(ReleaseCalendar::chooseFeatured($months, '2027-01', '2027-03', 21))->equals('2027-03');
        verify(ReleaseCalendar::chooseFeatured($months, '2027-01', '2027-02', 21))->equals('2027-01');
        verify(ReleaseCalendar::chooseFeatured($months, '2027-02', null, 5))->null();
    }
}
