<?php

namespace common\components;

use common\enums\StatusEnum;
use common\models\Set;
use common\models\Theme;
use Yii;
use yii\db\ActiveQuery;

/**
 * Rankings by piece count: /lego/largest (all themes) and /lego/largest/<key>.
 */
final class LargestSets
{
    public const LIMIT = 25;

    /** key => [name shown, theme name, subtheme name or null] */
    public const RANKINGS = [
        'star-wars'     => ['Star Wars', 'Star Wars', null],
        'star-wars-ucs' => ['Star Wars UCS', 'Star Wars', 'Ultimate Collector Series'],
        'technic'       => ['Technic', 'Technic', null],
        'icons'         => ['Icons', 'Icons', null],
        'harry-potter'  => ['Harry Potter', 'Harry Potter', null],
        'ninjago'       => ['Ninjago', 'Ninjago', null],
        'ideas'         => ['Ideas', 'Ideas', null],
        'city'          => ['City', 'City', null],
        'friends'       => ['Friends', 'Friends', null],
        'marvel'        => ['Marvel', 'Marvel Super Heroes', null],
    ];

    public const UPCOMING = 'upcoming';
    public const ON_SALE = 'on-sale';
    public const RETIRED = 'retired';
    public const UNKNOWN = 'unknown';

    /** Never sold on their own. */
    private const EXCLUDED_AVAILABILITY = ['Not sold', 'Promotional', 'Insiders Reward', 'Magazine gift', 'LEGO Gift with Purchase', 'Educational', '{Not specified}'];
    /** Parts for a picture of your choice, not a model. */
    private const EXCLUDED_NUMBERS = ['40179'];
    /** Without an exit date a set counts as on sale for this many years after its own. */
    private const ON_SALE_YEARS = 3;
    private const CACHE_TTL = 3600;

    /** Key of the ranking of a whole theme, or null. */
    public static function keyForTheme(string $themeName): ?string
    {
        foreach (self::RANKINGS as $key => [, $theme, $subtheme]) {
            if ($subtheme === null && $theme === $themeName) {
                return $key;
            }
        }

        return null;
    }

    /** @return Set[] biggest first */
    public static function sets(?string $key): array
    {
        $ids = Yii::$app->cache->getOrSet(['largest-sets', 1, (string)$key, self::LIMIT], static function () use ($key): array {
            $query = self::soldSets()->select('s.id')
                ->orderBy(['s.pieces' => SORT_DESC, 's.id' => SORT_ASC])
                ->limit(self::LIMIT);
            if ($key !== null) {
                [, $theme, $subtheme] = self::RANKINGS[$key];
                $query->andWhere(['t.name' => $theme]);
                if ($subtheme !== null) {
                    $query->innerJoin(['st' => Theme::tableName()], 'st.id = s.subtheme_id')->andWhere(['st.name' => $subtheme]);
                }
            }

            return array_map('intval', $query->column());
        }, self::CACHE_TTL);

        return self::byIds($ids);
    }

    /** Sets that were sold one by one: no bundles, gifts or parts packs. Aliases: s, t (theme). */
    public static function soldSets(): ActiveQuery
    {
        return Set::find()->alias('s')
            ->innerJoin(['t' => Theme::tableName()], 't.id = s.theme_id AND t.status = ' . StatusEnum::ACTIVE->value)
            ->where(['s.status' => StatusEnum::ACTIVE->value])
            ->andWhere(['or', ['s.availability' => null], ['not', ['s.availability' => self::EXCLUDED_AVAILABILITY]]])
            ->andWhere(['not', ['s.number' => self::EXCLUDED_NUMBERS]])
            // Several sets in one box: 66xxx co-packs, 7-digit product collections, "Bundle", "BIGBOX".
            ->andWhere(['not', ['regexp', 's.number', '^(66[0-9]{3}|[0-9]{7}|[A-Za-z]+)$']])
            ->andWhere(['not', ['like', 's.name', 'Bundle']]);
    }

    /**
     * @param int[] $ids
     * @return Set[] in the order of $ids
     */
    public static function byIds(array $ids): array
    {
        $sets = $ids === [] ? [] : Set::find()->with(['theme', 'setPrices', 'mainImageRelation'])->where(['id' => $ids])->indexBy('id')->all();

        return array_values(array_filter(array_map(static fn(int $id): ?Set => $sets[$id] ?? null, $ids)));
    }

    /** Can it still be bought, judging by Brickset's dates. */
    public static function state(?string $launchDate, ?string $exitDate, int $year, ?string $today = null): string
    {
        $today ??= date('Y-m-d');
        if ((string)$launchDate > $today) {
            return self::UPCOMING;
        }
        if ((string)$exitDate !== '') {
            return $exitDate < $today ? self::RETIRED : self::ON_SALE;
        }

        return $year >= (int)substr($today, 0, 4) - self::ON_SALE_YEARS ? self::ON_SALE : self::UNKNOWN;
    }
}
