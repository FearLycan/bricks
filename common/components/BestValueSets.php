<?php

namespace common\components;

use common\models\Set;
use Yii;

/**
 * Sets in stores with the lowest list price per piece: /lego/price-per-piece and
 * /lego/price-per-piece/<key>. Same theme keys as LargestSets where a theme has both.
 */
final class BestValueSets
{
    public const LIMIT = 25;
    public const MIN_PIECES = 200;

    /** key => [name shown, theme name] */
    public const RANKINGS = [
        'star-wars'       => ['Star Wars', 'Star Wars'],
        'technic'         => ['Technic', 'Technic'],
        'icons'           => ['Icons', 'Icons'],
        'harry-potter'    => ['Harry Potter', 'Harry Potter'],
        'ninjago'         => ['Ninjago', 'Ninjago'],
        'ideas'           => ['Ideas', 'Ideas'],
        'city'            => ['City', 'City'],
        'friends'         => ['Friends', 'Friends'],
        'marvel'          => ['Marvel', 'Marvel Super Heroes'],
        'creator'         => ['Creator', 'Creator'],
        'disney'          => ['Disney', 'Disney'],
        'botanicals'      => ['Botanicals', 'Botanicals'],
        'minecraft'       => ['Minecraft', 'Minecraft'],
        'speed-champions' => ['Speed Champions', 'Speed Champions'],
    ];

    /** Sets without an exit date count as in stores only this many years back. */
    private const UNDATED_YEARS = 2;
    private const CACHE_TTL = 3600;

    /**
     * @param bool $euro LEGO.com Germany prices, otherwise US prices
     * @return array{sets: Set[], perPiece: array<int, float>, average: float, compared: int}
     *         perPiece: price in whole currency units by set id
     */
    public static function ranking(?string $key, bool $euro): array
    {
        $data = Yii::$app->cache->getOrSet(['best-value-sets', 1, (string)$key, $euro, date('Y-m-d')], static function () use ($key, $euro): array {
            $today = date('Y-m-d');
            $price = $euro
                ? "(SELECT MIN(sp.retail_price_cents) FROM {{%set_price}} sp WHERE sp.set_id = s.id AND sp.country_code = 'DE' AND sp.retail_price_cents > 0)"
                : 's.price';
            $rows = LargestSets::soldSets()
                ->select(['id' => 's.id', 'pieces' => 's.pieces', 'price' => $price])
                ->andWhere(['>=', 's.pieces', self::MIN_PIECES])
                ->andWhere(['<=', 's.launch_date', $today])
                ->andWhere(['or', ['>=', 's.exit_date', $today], ['and', ['s.exit_date' => null], ['>=', 's.year', (int)date('Y') - self::UNDATED_YEARS]]])
                ->andFilterWhere(['t.name' => $key === null ? null : self::RANKINGS[$key][1]])
                ->asArray()->all();

            return self::rank($rows);
        }, self::CACHE_TTL);

        return ['sets' => LargestSets::byIds(array_keys($data['perPiece']))] + $data;
    }

    /**
     * @param array<int, array{id: int|string, pieces: int|string, price: int|string|null}> $rows prices in cents
     * @return array{perPiece: array<int, float>, average: float, compared: int}
     */
    public static function rank(array $rows): array
    {
        $perPiece = $pieces = [];
        foreach ($rows as $row) {
            if ((int)$row['price'] > 0 && (int)$row['pieces'] > 0) {
                $perPiece[(int)$row['id']] = (int)$row['price'] / (int)$row['pieces'] / 100;
                $pieces[(int)$row['id']] = (int)$row['pieces'];
            }
        }
        uksort($perPiece, static fn(int $a, int $b): int => [$perPiece[$a], $pieces[$b], $a] <=> [$perPiece[$b], $pieces[$a], $b]);

        return [
            'perPiece' => array_slice($perPiece, 0, self::LIMIT, true),
            'average'  => $perPiece === [] ? 0.0 : array_sum($perPiece) / count($perPiece),
            'compared' => count($perPiece),
        ];
    }
}
