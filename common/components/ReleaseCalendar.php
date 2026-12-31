<?php

namespace common\components;

use common\enums\StatusEnum;
use common\models\Set;
use common\models\Theme;
use Yii;
use yii\db\ActiveQuery;

/**
 * LEGO releases by month (/lego/releases, /lego/releases/2027-01) and by year (/lego/releases/2027).
 *
 * A month gets a page on its own once it has MIN_SETS real sets, so announced sets
 * open future months without any publishing step, and past months stay as an archive.
 * Shared by the pages, the homepage links, the set page and the sitemap.
 */
final class ReleaseCalendar
{
    public const FIRST_MONTH = '2026-01';
    public const MIN_SETS = 10;
    public const MIN_PIECES = 30;
    /** A year gets a page from this many sets. */
    public const MIN_YEAR_SETS = 50;
    /** The homepage banner skips months with fewer sets than this. */
    public const MIN_FEATURED = 20;
    /** From the day after this one the banner looks ahead to the next month. */
    private const FEATURE_CURRENT_UNTIL = 20;

    /** `set.availability` values that are not releases of their own. Gifts with purchase stay on the list. */
    private const EXCLUDED_AVAILABILITY = ['Magazine gift', 'Promotional', 'Insiders Reward'];
    private const GWP = 'LEGO Gift with Purchase';
    private const CACHE_TTL = 1800;

    /** Sets shown first in "Highlights"; the rest is filled in automatically. */
    private const HIGHLIGHTS = [
        '2027-01' => ['11391', '42248', '75467', '76487'],
    ];

    /**
     * Months that have a page, oldest first.
     *
     * @return array<string, array{count: int, themes: string[], covers: int[], updated: ?string}> "2027-01" => ...
     */
    public static function months(): array
    {
        return Yii::$app->cache->getOrSet(['release-calendar', 2, self::FIRST_MONTH, self::MIN_SETS], static function (): array {
            $rows = self::query()
                ->select(['s.id', 's.number', 's.pieces', 's.availability', 's.launch_date', 's.updated_at', 's.created_at', 'theme' => 't.name'])
                ->andWhere(['>=', 's.launch_date', self::FIRST_MONTH . '-01'])
                ->orderBy(['s.launch_date' => SORT_ASC, 's.pieces' => SORT_DESC, 's.id' => SORT_ASC])
                ->asArray()->all();

            $byMonth = [];
            foreach ($rows as $row) {
                $byMonth[substr((string)$row['launch_date'], 0, 7)][] = $row;
            }
            $out = [];
            foreach ($byMonth as $month => $sets) {
                if (count($sets) < self::MIN_SETS) {
                    continue;
                }
                $themes = array_count_values(array_column($sets, 'theme'));
                arsort($themes);
                $out[$month] = [
                    'count'  => count($sets),
                    'themes' => array_map('strval', array_keys(array_slice($themes, 0, 4, true))),
                    'covers' => array_map(static fn(array $s): int => (int)$s['id'], self::pickHighlights($month, $sets, 3)),
                    'updated' => max(array_map(static fn(array $s): string => (string)($s['updated_at'] ?? $s['created_at']), $sets)) ?: null,
                ];
            }
            ksort($out);

            return $out;
        }, self::CACHE_TTL);
    }

    /**
     * Years that have a page, oldest first: how many sets each theme gets in each month.
     * Sets without a date count for their Brickset year, but only while that year lasts
     * (later the undated ones are mostly parts and sets that were never sold).
     *
     * @return array<int, array{
     *     count: int, undated: int, adults: int, exclusive: int, updated: ?string, highlights: int[],
     *     months: array<string, int>,
     *     themes: array<string, array{slug: string, count: int, undated: int, months: array<string, int>, top: int}>
     * }> months are "01".."12", only those with sets
     */
    public static function years(?int $thisYear = null): array
    {
        $thisYear ??= (int)date('Y');

        return Yii::$app->cache->getOrSet(['release-years', 1, $thisYear, self::MIN_YEAR_SETS], static function () use ($thisYear): array {
            $rows = self::query(false)
                ->select(['s.id', 's.number', 's.pieces', 's.age', 's.availability', 's.launch_date', 's.year', 's.updated_at', 's.created_at', 'theme' => 't.name', 'theme_slug' => 't.slug'])
                ->andWhere(['or',
                    ['>=', 's.launch_date', self::FIRST_MONTH . '-01'],
                    ['and', ['s.launch_date' => null], ['>=', 's.year', $thisYear]],
                ])
                ->orderBy(['s.pieces' => SORT_DESC, 's.id' => SORT_ASC])
                ->asArray()->all();
            $byYear = [];
            foreach ($rows as $row) {
                $byYear[$row['launch_date'] !== null ? (int)substr((string)$row['launch_date'], 0, 4) : (int)$row['year']][] = $row;
            }
            ksort($byYear);

            return array_map(
                [self::class, 'summarizeYear'],
                array_filter($byYear, static fn(array $sets): bool => count($sets) >= self::MIN_YEAR_SETS),
            );
        }, self::CACHE_TTL);
    }

    public static function hasYear(int $year): bool
    {
        return isset(self::years()[$year]);
    }

    /**
     * @param array<int, array<string, mixed>> $sets rows of one year, biggest first
     * @return array<string, mixed> see years()
     */
    public static function summarizeYear(array $sets): array
    {
        $months = $themes = [];
        $undated = 0;
        foreach ($sets as $set) {
            $name = (string)$set['theme'];
            $themes[$name] ??= ['slug' => (string)$set['theme_slug'], 'count' => 0, 'undated' => 0, 'months' => [], 'top' => (int)$set['id']];
            $themes[$name]['count']++;
            if ($set['launch_date'] === null) {
                $undated++;
                $themes[$name]['undated']++;
                continue;
            }
            $month = substr((string)$set['launch_date'], 5, 2);
            $months[$month] = ($months[$month] ?? 0) + 1;
            $themes[$name]['months'][$month] = ($themes[$name]['months'][$month] ?? 0) + 1;
        }
        ksort($months);
        uksort($themes, static fn($a, $b): int => [$themes[$b]['count'], (string)$a] <=> [$themes[$a]['count'], (string)$b]);

        return [
            'count'      => count($sets),
            'undated'    => $undated,
            'adults'     => count(array_filter($sets, static fn(array $s): bool => (int)$s['age'] >= 18)),
            'exclusive'  => count(array_filter($sets, static fn(array $s): bool => $s['availability'] === 'LEGO exclusive')),
            'updated'    => max(array_map(static fn(array $s): string => (string)($s['updated_at'] ?? $s['created_at']), $sets)) ?: null,
            'highlights' => array_map(static fn(array $s): int => (int)$s['id'], self::pickHighlights('', $sets)),
            'months'     => $months,
            'themes'     => $themes,
        ];
    }

    public static function has(string $month): bool
    {
        return isset(self::months()[$month]);
    }

    /** @return array{prev: ?string, next: ?string} neighbouring months that have a page */
    public static function neighbours(string $month): array
    {
        $prev = $next = null;
        foreach (array_keys(self::months()) as $m) {
            if ($m < $month) {
                $prev = $m;
            } elseif ($m > $month) {
                $next = $m;
                break;
            }
        }

        return ['prev' => $prev, 'next' => $next];
    }

    /** The newest month that has already started, or null. */
    public static function latestStarted(?string $thisMonth = null): ?string
    {
        $thisMonth ??= date('Y-m');
        $started = array_filter(array_keys(self::months()), static fn(string $m): bool => $m <= $thisMonth);

        return $started === [] ? null : max($started);
    }

    /** The first month that has not started yet, or null. */
    public static function nextUpcoming(?string $thisMonth = null): ?string
    {
        $thisMonth ??= date('Y-m');
        $upcoming = array_filter(array_keys(self::months()), static fn(string $m): bool => $m > $thisMonth);

        return $upcoming === [] ? null : min($upcoming);
    }

    /**
     * Month for the homepage banner: the current one until the 20th, then the next one
     * that has a page; the other of the two when the first is missing or too small.
     */
    public static function featuredMonth(?\DateTimeImmutable $today = null): ?string
    {
        $today ??= new \DateTimeImmutable('today');
        $current = $today->format('Y-m');

        return self::chooseFeatured(self::months(), $current, self::nextUpcoming($current), (int)$today->format('j'));
    }

    /** @param array<string, array{count: int}> $months */
    public static function chooseFeatured(array $months, string $current, ?string $next, int $day): ?string
    {
        foreach ($day <= self::FEATURE_CURRENT_UNTIL ? [$current, $next] : [$next, $current] as $month) {
            if ($month !== null && ($months[$month]['count'] ?? 0) >= self::MIN_FEATURED) {
                return $month;
            }
        }

        return null;
    }

    /**
     * All sets of a month, biggest first.
     *
     * @return Set[]
     */
    public static function sets(string $month): array
    {
        $from = $month . '-01';

        return self::query()
            ->with(['theme', 'setPrices', 'mainImageRelation'])
            ->andWhere(['between', 's.launch_date', $from, date('Y-m-t', strtotime($from))])
            ->orderBy(['s.pieces' => SORT_DESC, 's.id' => SORT_ASC])
            ->all();
    }

    /**
     * Hand-picked sets first, then the biggest set of each theme not shown yet.
     *
     * @param array<int, Set|array<string, mixed>> $sets biggest first
     * @return array<int, Set|array<string, mixed>>
     */
    public static function pickHighlights(string $month, array $sets, int $limit = 4): array
    {
        $theme = static fn(Set|array $s): string => is_array($s) ? (string)$s['theme'] : (string)($s->theme->name ?? '');
        $picked = $used = [];
        foreach (self::HIGHLIGHTS[$month] ?? [] as $number) {
            foreach ($sets as $i => $set) {
                if ((string)$set['number'] === $number) {
                    $picked[$i] = $set;
                    $used[$theme($set)] = true;
                    break;
                }
            }
        }
        foreach ($sets as $i => $set) {
            if (count($picked) >= $limit) {
                break;
            }
            if (isset($picked[$i]) || isset($used[$theme($set)]) || $set['availability'] === self::GWP) {
                continue;
            }
            $picked[$i] = $set;
            $used[$theme($set)] = true;
        }

        return array_slice(array_values($picked), 0, $limit);
    }

    private static function query(bool $dated = true): ActiveQuery
    {
        $query = Set::find()->alias('s')
            ->innerJoin(['t' => Theme::tableName()], 't.id = s.theme_id AND t.status = ' . StatusEnum::ACTIVE->value)
            ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
            ->andWhere(['>=', 's.pieces', self::MIN_PIECES])
            ->andWhere(['or', ['s.availability' => null], ['not', ['s.availability' => self::EXCLUDED_AVAILABILITY]]]);

        return $dated ? $query->andWhere(['not', ['s.launch_date' => null]]) : $query;
    }
}
