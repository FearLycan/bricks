<?php

namespace common\components\brickset;

/**
 * Release date of a getSets item.
 */
final class BricksetDates
{
    /**
     * `launchDate` as Brickset gives it. Without one: the day LEGO.com first listed the set,
     * except when that day is before the set's own year. That is the start of preorders
     * (2027 sets listed on 2-3 December 2026 landed on the December 2026 release page):
     * a set listed in December belongs to the 1 January wave, an earlier listing says
     * nothing about the release, so the date stays empty.
     *
     * @param array<string, mixed> $set
     */
    public static function launchDate(array $set): ?string
    {
        $launch = self::parse($set['launchDate'] ?? null);
        if ($launch !== null) {
            return $launch;
        }
        $listed = self::parse($set['LEGOCom']['US']['dateFirstAvailable'] ?? null);
        $year = (int)($set['year'] ?? 0);
        if ($listed === null || $year === 0 || (int)substr($listed, 0, 4) >= $year) {
            return $listed;
        }

        return substr($listed, 0, 7) === ($year - 1) . '-12' ? $year . '-01-01' : null;
    }

    /** True when launchDate() had to replace a preorder listing date. */
    public static function isPreorderListing(array $set): bool
    {
        return self::parse($set['launchDate'] ?? null) === null
            && self::launchDate($set) !== self::parse($set['LEGOCom']['US']['dateFirstAvailable'] ?? null);
    }

    public static function parse(mixed $value): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }
        $date = date_create($value);

        return $date === false ? null : $date->format('Y-m-d');
    }
}
