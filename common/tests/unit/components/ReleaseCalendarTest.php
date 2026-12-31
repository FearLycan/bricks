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

    public function testYearCountsThemesByMonth(): void
    {
        $row = static fn(int $id, string $theme, ?string $date, int $age = 8): array => [
            'id' => $id, 'number' => (string)$id, 'theme' => $theme, 'theme_slug' => strtolower($theme), 'launch_date' => $date,
            'age' => $age, 'availability' => 'Retail', 'updated_at' => null, 'created_at' => '2026-12-31 10:00:00',
        ];
        $year = ReleaseCalendar::summarizeYear([
            $row(1, 'Icons', '2027-03-01', 18), $row(2, 'City', '2027-03-01'), $row(3, 'City', '2027-01-01'), $row(4, 'City', null),
        ]);

        verify($year['count'])->equals(4);
        verify($year['undated'])->equals(1);
        verify($year['adults'])->equals(1);
        verify($year['months'])->same(['01' => 1, '03' => 2]);
        verify(array_keys($year['themes']))->equals(['City', 'Icons']);
        verify($year['themes']['City'])->equals(['slug' => 'city', 'count' => 3, 'undated' => 1, 'months' => ['03' => 1, '01' => 1], 'top' => 2]);
        verify($year['highlights'])->equals([1, 2]);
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
