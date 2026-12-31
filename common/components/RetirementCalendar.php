<?php

namespace common\components;

use common\enums\StatusEnum;
use common\models\Set;
use common\models\Theme;
use Yii;
use yii\db\ActiveQuery;

/**
 * LEGO retirements by year (/lego/retiring/2027).
 *
 * A year gets a page once Brickset has exit dates for MIN_SETS real sets, so the next year
 * opens by itself when its list is reasonably complete, and past years stay as an archive.
 * Shared by the page, the links to it and the sitemap.
 */
final class RetirementCalendar
{
    public const FIRST_YEAR = 2026;
    public const MIN_SETS = 200;
    public const MIN_PIECES = 30;
    /** LEGO retires sets on 31 July and 31 December; the few dates in between go to the next of the two. */
    public const WAVES = ['07', '12'];

    /** Not sets anyone can buy, so nothing to retire. */
    private const EXCLUDED_AVAILABILITY = ['Magazine gift', 'Promotional', 'Insiders Reward', 'LEGO Gift with Purchase'];
    private const CACHE_TTL = 1800;

    /** @return array<int, array{count: int, updated: ?string}> years that have a page, oldest first */
    public static function years(): array
    {
        return Yii::$app->cache->getOrSet(['retirement-calendar', 1, self::FIRST_YEAR, self::MIN_SETS], static function (): array {
            $rows = self::query()
                ->select(['year' => 'YEAR(s.exit_date)', 'n' => 'COUNT(*)', 'updated' => 'MAX(COALESCE(s.updated_at, s.created_at))'])
                ->andWhere(['>=', 's.exit_date', self::FIRST_YEAR . '-01-01'])
                ->groupBy(['YEAR(s.exit_date)'])
                ->having(['>=', 'COUNT(*)', self::MIN_SETS])
                ->orderBy(['year' => SORT_ASC])
                ->asArray()->all();
            $years = [];
            foreach ($rows as $row) {
                $years[(int)$row['year']] = ['count' => (int)$row['n'], 'updated' => $row['updated']];
            }

            return $years;
        }, self::CACHE_TTL);
    }

    public static function has(int $year): bool
    {
        return isset(self::years()[$year]);
    }

    /** "07" for dates up to 31 July, "12" for the rest of the year. */
    public static function wave(string $exitDate): string
    {
        return substr($exitDate, 5, 2) <= '07' ? '07' : '12';
    }

    /** @return Set[] biggest first */
    public static function sets(int $year): array
    {
        return self::query()
            ->with(['theme', 'setPrices', 'mainImageRelation'])
            ->andWhere(['between', 's.exit_date', $year . '-01-01', $year . '-12-31'])
            ->orderBy(['s.pieces' => SORT_DESC, 's.id' => SORT_ASC])
            ->all();
    }

    private static function query(): ActiveQuery
    {
        return Set::find()->alias('s')
            ->innerJoin(['t' => Theme::tableName()], 't.id = s.theme_id AND t.status = ' . StatusEnum::ACTIVE->value)
            ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
            ->andWhere(['>=', 's.pieces', self::MIN_PIECES])
            ->andWhere(['not', ['s.exit_date' => null]])
            ->andWhere(['or', ['s.availability' => null], ['not', ['s.availability' => self::EXCLUDED_AVAILABILITY]]]);
    }
}
