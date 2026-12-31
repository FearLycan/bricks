<?php

namespace common\components;

use common\enums\StatusEnum;
use common\models\Set;
use Yii;
use yii\db\Expression;

/**
 * Collections people build up set by set: /lego/collections/<key>. One Brickset subtheme each.
 * Texts: frontend\components\CollectionPage.
 */
final class SetCollections
{
    /** key => subtheme name */
    public const COLLECTIONS = [
        'winter-village'    => 'Winter Village Collection',
        'modular-buildings' => 'Modular Buildings Collection',
    ];

    private const CACHE_TTL = 3600;

    /** @return int[] set ids, oldest first */
    public static function ids(string $key): array
    {
        return Yii::$app->cache->getOrSet(['set-collection', 1, $key], static fn(): array => array_map('intval', Set::find()->alias('s')
            ->select('s.id')
            ->innerJoinWith(['subtheme st'], false)
            ->where(['s.status' => StatusEnum::ACTIVE->value, 'st.name' => self::COLLECTIONS[$key]])
            ->orderBy(new Expression("COALESCE(s.launch_date, CONCAT(s.year, '-12-31')), s.id"))
            ->column()), self::CACHE_TTL);
    }

    /** @return Set[] oldest first */
    public static function sets(string $key): array
    {
        $ids = self::ids($key);
        $sets = $ids === [] ? [] : Set::find()->with(['theme', 'setPrices', 'mainImageRelation'])->where(['id' => $ids])->indexBy('id')->all();

        return array_values(array_filter(array_map(static fn(int $id): ?Set => $sets[$id] ?? null, $ids)));
    }

    /** @return array{key: string, position: int, total: int}|null */
    public static function forSet(Set $set): ?array
    {
        $key = array_search((string)($set->subtheme->name ?? ''), self::COLLECTIONS, true);
        if ($key === false) {
            return null;
        }
        $ids = self::ids($key);
        $index = array_search((int)$set->id, $ids, true);

        return $index === false ? null : ['key' => $key, 'position' => $index + 1, 'total' => count($ids)];
    }
}
