<?php

namespace frontend\modules\homepage\services;

use common\components\SeasonalEventResolver;
use common\enums\image\KindEnum;
use common\enums\image\TypeEnum;
use common\enums\StatusEnum;
use common\models\OwnedSet;
use common\models\Set;
use common\models\SetImage;
use common\models\SetMinifig;
use common\models\Theme;
use common\models\User;
use common\models\Wishlist;
use frontend\components\SeoHelper;
use frontend\components\T;
use Yii;
use yii\db\Expression;
use yii\helpers\Url;

/**
 * Source of truth for the homepage content.
 *
 * Each public method returns a section payload. Controllers and views must
 * not query the database directly — they consume what this service provides.
 * See frontend/modules/homepage/PLAN.md.
 */
class HomepageContentService
{
    /**
     * Cache TTLs in seconds. Read from Yii::$app->params with sane fallbacks.
     * Set any to 0 in params-local.php to bypass cache (e.g. for local dev).
     */
    private int $cacheTtlCatalog;
    private int $cacheTtlOnSale;
    private int $cacheTtlBranding;
    private int $cacheTtlPersonal;

    public function __construct()
    {
        $params = Yii::$app->params;

        $this->cacheTtlCatalog = (int)($params['homepage.cache.catalog'] ?? 600);
        $this->cacheTtlOnSale = (int)($params['homepage.cache.onSale'] ?? 300);
        $this->cacheTtlBranding = (int)($params['homepage.cache.branding'] ?? 1800);
        $this->cacheTtlPersonal = (int)($params['homepage.cache.personal'] ?? 60);
    }

    /**
     * Cache wrapper that bypasses the cache when TTL <= 0 (useful for local dev).
     *
     * @template T
     * @param callable():T $producer
     * @return T
     */
    private function cached(string $key, callable $producer, int $ttl)
    {
        if ($ttl <= 0) {
            return $producer();
        }

        return Yii::$app->cache->getOrSet($key, $producer, $ttl);
    }

    /**
     * @return Set[]
     */
    public function getHeroSlides(int $limit = 5): array
    {
        // Only sets sold on their own, with a list price: a slide without a
        // price (gift with purchase, 5-piece polybag) looked empty.
        return $this->cached("homepage.hero.v2.{$limit}", function () use ($limit) {
            return Set::find()
                ->alias('s')
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(self::realSetCondition())
                ->andWhere(['>', 's.price', 0])
                ->andWhere(['not', ['s.rating' => null]])
                ->andWhere(['>=', 's.rating', 4.3])
                ->andWhere(['or',
                            ['s.launch_date' => null],
                            ['<=', 's.launch_date', new Expression('CURDATE()')],
                ])
                ->with(['mainImageRelation', 'images', 'theme', 'subtheme', 'setOffers', 'setPrices'])
                ->orderBy(new Expression('s.launch_date IS NULL ASC, s.launch_date DESC, s.rating DESC, s.id DESC'))
                ->limit($limit)
                ->all();
        }, $this->cacheTtlBranding);
    }

    /**
     * Returns the structure for the three browse tabs (New / Themes / For who).
     * Each tab has a translated label and a list of tile DTOs:
     *   ['label' => string, 'url' => string, 'image' => string, 'accent' => ?string]
     *
     * @return array<string, array{label: string, tiles: array<int, array{label: string, url: string, image: string, accent: ?string}>}>
     */
    public function getBrowseTabs(): array
    {
        $themes = $this->getThemeTiles();

        return [
            'new'      => [
                'label' => T::tr('New'),
                'tiles' => $this->buildNewTabTiles($themes),
            ],
            /*'themes'   => [
                'label' => T::tr('Themes'),
                'tiles' => $this->themesToTiles($themes),
            ],*/
            'audience' => [
                'label' => T::tr('For who'),
                'tiles' => $this->buildAudienceTabTiles(),
            ],
        ];
    }

    /**
     * "LEGO by age" row on the homepage: one tile per audience landing page
     * (SeoHelper::audiencePages), with an age range, a colour and a set photo
     * (unique within the row).
     *
     * @return array<int, array{range: string, label: string, url: string, cover: ?string, color: string, color2: string, soft: string}>
     */
    public function getAgeTiles(): array
    {
        $used = [];
        $rows = [
            ['for-toddlers', '1–4', T::tr('Toddlers'), '#195eb7', '#1e6fd9', '#e7f0fd'],
            ['for-kids', '5–8', T::tr('Kids'), '#b8291f', '#d93025', '#fde9e7'],
            ['for-tweens', '9–12', T::tr('Older kids'), '#166e3c', '#1a8648', '#e6f6ec'],
            ['for-teens', '13+', T::tr('Teens'), '#b1266b', '#d33282', '#fdebf4'],
            ['for-adults', '18+', T::tr('Adults'), '#1a1a2e', '#33334d', '#eceef3'],
        ];
        $tiles = [];
        foreach ($rows as [$slug, $range, $label, $color, $color2, $soft]) {
            $tiles[] = [
                'range'  => $range,
                'label'  => $label,
                'url'    => \frontend\components\LangUrl::to('/lego/' . $slug),
                'cover'  => $this->pickCover($slug, $used),
                'color'  => $color,
                'color2' => $color2,
                'soft'   => $soft,
            ];
        }

        return $tiles;
    }

    /**
     * @param Theme[] $themes
     * @return array<int, array{label: string, url: string, image: ?string, cover: ?string, accent: ?string}>
     */
    private function buildNewTabTiles(array $themes): array
    {
        $used = [];
        $tiles = [
            $this->makeTile(T::tr('All new arrivals'), ['/lego'], 'gradient-blue', $this->pickCover('new', $used), 'new-arrivals'),
            $this->makeTile(T::tr('On sale'), ['/lego/on-sale'], 'gradient-red', $this->pickCover('on-sale', $used), 'on-sale'),
            $this->makeTile(T::tr('LEGO® for adults'), ['/lego/for-adults'], 'gradient-purple', $this->pickCover('for-adults', $used), 'adults'),
            $this->makeTile(T::tr('Browse all sets'), ['/lego'], 'gradient-amber', $this->pickCover('top', $used), 'all-sets'),
        ];

        foreach (array_slice($themes, 0, 4) as $theme) {
            $tiles[] = $this->themeToTile($theme, $used);
        }

        return $tiles;
    }

    /**
     * @return array<int, array{label: string, url: string, image: ?string, cover: ?string, accent: ?string}>
     */
    private function buildAudienceTabTiles(): array
    {
        $used = [];

        return [
            $this->makeTile(T::tr('For toddlers (1+)'), ['/lego/for-toddlers'], 'gradient-pink', $this->pickCover('for-toddlers', $used), 'toddlers'),
            $this->makeTile(T::tr('For kids (5–8)'), ['/lego/for-kids'], 'gradient-amber', $this->pickCover('for-kids', $used), 'kids'),
            $this->makeTile(T::tr('For tweens (9–12)'), ['/lego/for-tweens'], 'gradient-green', $this->pickCover('for-tweens', $used), 'tweens'),
            $this->makeTile(T::tr('For teens (13+)'), ['/lego/for-teens'], 'gradient-blue', $this->pickCover('for-teens', $used), 'teens'),
            $this->makeTile(T::tr('For adults (18+)'), ['/lego/for-adults'], 'gradient-purple', $this->pickCover('for-adults', $used), 'adults'),
            $this->makeTile(T::tr('Small builds (≤200 pcs)'), ['/lego/small-builds'], 'gradient-teal', $this->pickCover('small-builds', $used), 'small-builds'),
            $this->makeTile(T::tr('Big builds (2000+ pcs)'), ['/lego/big-builds'], 'gradient-red', $this->pickCover('big-builds', $used), 'big-builds'),
            $this->makeTile(T::tr('Browse all sets'), ['/lego'], 'gradient-slate', $this->pickCover('top', $used), 'all-sets'),
        ];
    }

    /**
     * @param int[] $used set ids already shown in the same group (kept unique)
     * @return array{label: string, url: string, cover: ?string, accent: ?string}
     */
    private function themeToTile(Theme $theme, array &$used = []): array
    {
        return [
            'label'  => (string)$theme->name,
            'url'    => \frontend\components\LangUrl::to("/lego/theme/{$theme->slug}"),
            'cover'  => $theme->getTileImageUrl() ?? $this->pickCover('theme-' . (int)$theme->id, $used),
            'accent' => null,
        ];
    }

    /**
     * Product photo per theme for the "Shop by theme" grid. A theme's own tile
     * image (set in the admin) wins; otherwise its flagship set's photo.
     *
     * @param Theme[] $themes
     * @return array<int, string|null> theme id => image url
     */
    public function getThemeCovers(array $themes): array
    {
        $used = [];
        $covers = [];
        foreach ($themes as $theme) {
            $covers[(int)$theme->id] = $theme->getTileImageUrl() ?? $this->pickCover('theme-' . (int)$theme->id, $used);
        }

        return $covers;
    }

    /**
     * @param array|string $route
     * @return array{label: string, url: string, image: ?string, cover: ?string, accent: ?string}
     */
    private function makeTile(string $label, $route, ?string $accent = null, ?string $cover = null, ?string $imageKey = null): array
    {
        return [
            'icon'   => self::TILE_ICONS[$imageKey ?? ''] ?? 'ph ph-squares-four',
            'label'  => $label,
            'url'    => Url::to($route),
            'image'  => $imageKey !== null ? $this->customTileImage($imageKey) : null,
            'cover'  => $cover,
            'accent' => $accent,
        ];
    }

    /**
     * Optional hand-made artwork for a fixed tile: drop a file named
     * `<key>.webp|jpg|jpeg|png` into frontend/web/images/browse/ and the tile
     * uses it (full-bleed); without a file the tile keeps the set photo.
     * Keys: new-arrivals, on-sale, all-sets, adults, toddlers, kids, tweens,
     * teens, small-builds, big-builds.
     */
    /** Bootstrap icon shown on a tile that has neither artwork nor a set photo. */
    private const TILE_ICONS = [
        'new-arrivals' => 'ph ph-sparkle',
        'on-sale'      => 'ph ph-tag',
        'all-sets'     => 'ph ph-squares-four',
        'adults'       => 'ph ph-coffee',
        'toddlers'     => 'ph ph-balloon',
        'kids'         => 'ph ph-rocket-launch',
        'tweens'       => 'ph ph-game-controller',
        'teens'        => 'ph ph-lightning',
        'small-builds' => 'ph ph-cube',
        'big-builds'   => 'ph ph-buildings',
    ];

    public function customTileImage(string $key): ?string
    {
        $dir = Yii::getAlias('@webroot') . '/images/browse/';
        foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
            $file = $dir . $key . '.' . $ext;
            if (is_file($file)) {
                // Version by mtime so a replaced file is not served from browser cache.
                return Yii::getAlias('@web') . '/images/browse/' . $key . '.' . $ext . '?v=' . filemtime($file);
            }
        }

        return null;
    }

    /**
     * Photo of a representative set for a tile, unique within $used.
     * Null when no set fits — the tile then shows its gradient only.
     *
     * @param int[] $used
     */
    public function pickCover(string $key, array &$used): ?string
    {
        foreach ($this->coverCandidates($key) as $setId => $url) {
            if (!in_array($setId, $used, true)) {
                $used[] = $setId;

                return $url;
            }
        }

        return null;
    }

    /** Cover keys that map to a `set.availability` value (same as the landing pages). */
    private const AVAILABILITY_COVERS = [
        'exclusive' => 'LEGO exclusive',
        'magazines' => 'Magazine gift',
    ];

    /**
     * Best-first candidates (set id => main image URL) for a tile key, cached.
     * Keys: new, top, on-sale, retiring-soon, exclusive, magazines, theme-<id>,
     * tag-<slug> and the audience slugs from SeoHelper::audiencePages().
     * Only active sets with a main image; small polybags are skipped where
     * they would make a weak cover.
     *
     * @return array<int, string>
     */
    private function coverCandidates(string $key): array
    {
        return $this->cached('homepage.cover.v2.' . $key, function () use ($key): array {
            if ($key === 'on-sale') {
                $result = [];
                foreach ($this->getOnSale(8) as $set) {
                    $image = $set->getMainImage();
                    if ($image !== null && trim((string)$image->url) !== '') {
                        $result[(int)$set->id] = Url::to($image->url);
                    }
                }

                return $result;
            }

            $query = Set::find()
                ->alias('s')
                ->select(['s.id', 'cover_url' => 'mi.url'])
                ->innerJoin(['mi' => SetImage::tableName()], 'mi.set_id = s.id AND mi.kind = :kind AND mi.type = :type', [
                    ':kind' => KindEnum::MAIN->value,
                    ':type' => TypeEnum::IMAGE->value,
                ])
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['<>', 'mi.url', ''])
                ->limit(8)
                ->asArray();

            // What makes a good cover: recent sets (Brickset has clean renders
            // on white; pre-2015 entries are often box scans with their own
            // backgrounds) and real builds (not games/gear with no pieces).
            $preferGoodCover = [
                new Expression("CASE WHEN s.launch_date >= '" . date('Y-m-d', strtotime('-8 years')) . "' THEN 0 ELSE 1 END"),
                new Expression('CASE WHEN s.pieces >= 50 THEN 0 ELSE 1 END'),
            ];

            $audience = SeoHelper::audiencePages()[$key]['filters'] ?? null;
            if ($key === 'new') {
                $query->andWhere(['<=', 's.launch_date', date('Y-m-d')])
                    ->andWhere(['>=', 's.pieces', 150])
                    ->orderBy(['s.launch_date' => SORT_DESC, 's.rating' => SORT_DESC]);
            } elseif ($key === 'top') {
                $query->andWhere(['not', ['s.rating' => null]])
                    ->orderBy([...$preferGoodCover, 's.rating' => SORT_DESC, 's.pieces' => SORT_DESC]);
            } elseif (str_starts_with($key, 'theme-')) {
                // Prefer real builds over polybags, but don't exclude small
                // ones outright: some themes (Duplo) are all under 100 pcs.
                $query->andWhere(['s.theme_id' => (int)substr($key, 6)])
                    ->orderBy([
                        ...$preferGoodCover,
                        new Expression('CASE WHEN s.pieces >= 100 THEN 0 ELSE 1 END'),
                        's.rating' => SORT_DESC,
                        's.pieces' => SORT_DESC,
                    ]);
            } elseif ($key === 'retiring-soon') {
                $query->andWhere(['>=', 's.exit_date', date('Y-m-d')])
                    ->andWhere(['<=', 's.exit_date', date('Y-m-d', strtotime('+' . Set::RETIRING_SOON_DAYS . ' days'))])
                    ->orderBy([...$preferGoodCover, 's.rating' => SORT_DESC, 's.pieces' => SORT_DESC]);
            } elseif (isset(self::AVAILABILITY_COVERS[$key])) {
                $query->andWhere(['s.availability' => self::AVAILABILITY_COVERS[$key]])
                    ->orderBy([...$preferGoodCover, 's.rating' => SORT_DESC, 's.pieces' => SORT_DESC]);
            } elseif (str_starts_with($key, 'tag-')) {
                $query->innerJoin('{{%set_tag}} ct', 'ct.set_id = s.id')
                    ->innerJoin('{{%tag}} ctg', 'ctg.id = ct.tag_id')
                    ->andWhere(['ctg.slug' => substr($key, 4)])
                    ->orderBy([...$preferGoodCover, 's.rating' => SORT_DESC, 's.pieces' => SORT_DESC]);
            } elseif ($audience !== null) {
                foreach (['age_min' => '>=', 'age_max' => '<='] as $field => $op) {
                    if (isset($audience[$field])) {
                        $query->andWhere([$op, 's.age', (int)$audience[$field]]);
                    }
                }
                foreach (['pieces_min' => '>=', 'pieces_max' => '<='] as $field => $op) {
                    if (isset($audience[$field])) {
                        $query->andWhere([$op, 's.pieces', (int)$audience[$field]]);
                    }
                }
                $query->orderBy([...$preferGoodCover, 's.rating' => SORT_DESC, 's.pieces' => SORT_DESC]);
            } else {
                return [];
            }

            $result = [];
            foreach ($query->all() as $row) {
                $result[(int)$row['id']] = Url::to((string)$row['cover_url']);
            }

            return $result;
        }, 21600);
    }

    /**
     * @return Theme[]
     */
    public function getThemeTiles(int $limit = 12): array
    {
        return $this->cached("homepage.themeTiles.{$limit}", function () use ($limit) {
            return Theme::find()
                ->alias('t')
                ->andWhere(['t.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['t.parent_id' => null])
                ->andWhere(['>', 't.sets_count', 0])
                ->orderBy(['t.sets_count' => SORT_DESC, 't.name' => SORT_ASC])
                ->limit($limit)
                ->all();
        }, $this->cacheTtlBranding);
    }

    /**
     * Homepage lists show sets people can buy: no gear (video games, posters,
     * plush: 0 pieces), no tiny polybags, and nothing that only comes free
     * (magazine gifts, promotions, gifts with purchase, Insiders rewards).
     */
    private static function realSetCondition(): array
    {
        return ['and',
            ['>=', 's.pieces', 30],
            ['or', ['s.availability' => null], ['not', ['s.availability' => self::NOT_FOR_SALE]]],
        ];
    }

    /** `set.availability` values of sets that are not sold on their own. */
    private const NOT_FOR_SALE = ['Magazine gift', 'Promotional', 'LEGO Gift with Purchase', 'Insiders Reward'];

    /**
     * @return Set[]
     */
    public function getNewArrivals(int $limit = 12): array
    {
        return $this->cached("homepage.newArrivals.v3.{$limit}", function () use ($limit) {
            return Set::find()
                ->alias('s')
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['not', ['s.launch_date' => null]])
                ->andWhere(['<=', 's.launch_date', new Expression('CURDATE()')])
                ->andWhere(self::realSetCondition())
                ->with(['mainImageRelation', 'theme', 'subtheme', 'setOffers', 'setPrices'])
                ->orderBy(['s.launch_date' => SORT_DESC, 's.id' => SORT_DESC])
                ->limit($limit)
                ->all();
        }, $this->cacheTtlCatalog);
    }

    /**
     * @return Set[]
     */
    public function getOnSale(int $limit = 12): array
    {
        return $this->cached("homepage.onSale.{$limit}", function () use ($limit) {
            $offerSubquery = '(SELECT o.set_id, MIN(o.price) AS min_price FROM {{%set_offer}} o'
                . ' INNER JOIN {{%store}} st ON st.id = o.store_id AND st.status = ' . StatusEnum::ACTIVE->value
                . ' WHERE o.currency_code = \'USD\' AND o.price > 0 GROUP BY o.set_id)';

            return Set::find()
                ->alias('s')
                ->select(['s.*'])
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['not', ['s.price' => null]])
                ->andWhere(['>', 's.price', 0])
                ->innerJoin($offerSubquery . ' so', 'so.set_id = s.id AND so.min_price < s.price')
                ->with(['mainImageRelation', 'theme', 'subtheme', 'setOffers', 'setPrices'])
                ->orderBy(new Expression('(s.price - so.min_price) / s.price DESC'))
                ->limit($limit)
                ->all();
        }, $this->cacheTtlOnSale);
    }

    /**
     * @return Set[]
     */
    public function getTopRated(int $limit = 12): array
    {
        return $this->cached("homepage.topRated.v3.{$limit}", function () use ($limit) {
            return Set::find()
                ->alias('s')
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['not', ['s.rating' => null]])
                ->andWhere(['>=', 's.rating', 4.0])
                // Recent sets only: old ones with a handful of 5.0 ratings are not something people can buy.
                ->andWhere(['>=', 's.year', new Expression('YEAR(CURDATE()) - 2')])
                ->andWhere(self::realSetCondition())
                ->with(['mainImageRelation', 'theme', 'subtheme', 'setOffers', 'setPrices'])
                ->orderBy(['s.rating' => SORT_DESC, 's.id' => SORT_DESC])
                ->limit($limit)
                ->all();
        }, $this->cacheTtlCatalog);
    }

    /**
     * @return Set[]
     */
    public function getComingSoon(int $limit = 12): array
    {
        return $this->cached("homepage.comingSoon.v3.{$limit}", function () use ($limit) {
            return Set::find()
                ->alias('s')
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['>', 's.launch_date', new Expression('CURDATE()')])
                ->andWhere(self::realSetCondition())
                ->with(['mainImageRelation', 'theme', 'subtheme', 'setOffers', 'setPrices'])
                ->orderBy(['s.launch_date' => SORT_ASC, 's.id' => SORT_ASC])
                ->limit($limit)
                ->all();
        }, $this->cacheTtlCatalog);
    }

    /**
     * @return Set[]
     */
    public function getForAdults(int $limit = 12): array
    {
        return $this->cached("homepage.forAdults.v3.{$limit}", function () use ($limit) {
            return Set::find()
                ->alias('s')
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['>=', 's.age', 18])
                ->andWhere(self::realSetCondition())
                ->with(['mainImageRelation', 'theme', 'subtheme', 'setOffers', 'setPrices'])
                ->orderBy(new Expression('s.rating IS NULL ASC, s.rating DESC, s.id DESC'))
                ->limit($limit)
                ->all();
        }, $this->cacheTtlCatalog);
    }

    /**
     * Seasonal hero block shown right after the homepage hero during a holiday
     * window. Returns null outside any window so the section disappears
     * entirely. Not cached: window flips at midnight and the payload depends on
     * the active language for label/intro/CTA copy.
     *
     * @return array{key:string,label:string,intro:string,image:string,icon:string,url:string,ctaLabel:string}|null
     */
    public function getSeasonalSpotlight(): ?array
    {
        $event = SeasonalEventResolver::getActiveEvent();
        if ($event === null) {
            return null;
        }

        [$label, $intro] = $this->seasonalCopy($event['key']);

        return [
            'key'      => $event['key'],
            'label'    => $label,
            'intro'    => $intro,
            'image'    => $event['image'],
            'icon'     => $event['icon'],
            'url'      => Url::to(['/lego/tag/seasonal', 'name' => $event['name_filter']]),
            'ctaLabel' => T::tr('Shop the collection'),
        ];
    }

    /**
     * @return array{0:string,1:string} [label, intro]
     */
    private function seasonalCopy(string $eventKey): array
    {
        return match ($eventKey) {
            SeasonalEventResolver::KEY_CHRISTMAS => [
                T::tr('Christmas LEGO® sets'),
                T::tr('Snowy builds, holiday scenes and sets that make good gifts.'),
            ],
            SeasonalEventResolver::KEY_HALLOWEEN => [
                T::tr('Halloween LEGO® sets'),
                T::tr('Spooky minifigures, haunted builds and seasonal scenes for the trick-or-treat season.'),
            ],
            SeasonalEventResolver::KEY_EASTER => [
                T::tr('Easter LEGO® sets'),
                T::tr('Bunnies, eggs and pastel builds to brighten the spring season.'),
            ],
            SeasonalEventResolver::KEY_VALENTINE => [
                T::tr("Valentine's Day LEGO® sets"),
                T::tr('Hearts, roses and giftable mini-builds for someone you love.'),
            ],
            default => [
                T::tr('Seasonal LEGO® sets'),
                T::tr('Limited-time seasonal builds you can collect right now.'),
            ],
        };
    }

    public function getThemeSpotlight(): ?Theme
    {
        $dayBucket = date('Y-m-d');
        return $this->cached("homepage.themeSpotlight.{$dayBucket}", function () {
            $candidates = Theme::find()
                ->alias('t')
                ->andWhere(['t.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['t.parent_id' => null])
                ->andWhere(['>=', 't.sets_count', 5])
                ->orderBy(['t.sets_count' => SORT_DESC])
                ->limit(8)
                ->all();

            if (empty($candidates)) {
                return null;
            }

            $index = (int)date('z') % count($candidates);

            return $candidates[$index];
        }, $this->cacheTtlBranding);
    }

    /**
     * Sets shown inside the theme spotlight: up to 4 picks, each with the
     * reason it was picked, plus the newest sets as text links (no set
     * appears twice). Only sets on sale now: launched, not retired, with a
     * main image. A set with no exit date counts as on sale only if it came
     * out this year or last year (older ones are usually gone from shelves).
     *
     * Badges: biggest, top-rated (rating >= 4.0), best price per piece
     * (300+ pieces), retiring soon. An empty slot is filled with the next
     * biggest set: "for collectors" if 18+, otherwise no badge.
     *
     * @return array{picks: list<array{set: Set, badge: ?string}>, news: Set[]}
     */
    public function getThemeSpotlightSets(Theme $theme, int $picks = 4, int $news = 3): array
    {
        $key = 'homepage.themeSpotlightSets.v2.' . (int)$theme->id . '.' . date('Y-m-d');

        return $this->cached($key, function () use ($theme, $picks, $news): array {
            $today = date('Y-m-d');
            $pool = Set::find()
                ->alias('s')
                ->select(['s.*'])
                ->innerJoin(['mi' => SetImage::tableName()], 'mi.set_id = s.id AND mi.kind = :kind AND mi.type = :type AND mi.url <> \'\'', [
                    ':kind' => KindEnum::MAIN->value,
                    ':type' => TypeEnum::IMAGE->value,
                ])
                ->andWhere(['s.theme_id' => (int)$theme->id])
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['not', ['s.launch_date' => null]])
                ->andWhere(['<=', 's.launch_date', $today])
                ->andWhere(['or',
                    ['>=', 's.exit_date', $today],
                    ['and', ['s.exit_date' => null], ['>=', 's.year', (int)date('Y') - 1]],
                ])
                ->andWhere(self::realSetCondition())
                ->with(['mainImageRelation', 'setPrices'])
                ->groupBy('s.id')
                ->limit(300)
                ->all();

            $taken = [];
            $result = [];
            $take = function (?Set $set, ?string $badge) use (&$taken, &$result): void {
                if ($set !== null && !isset($taken[(int)$set->id])) {
                    $taken[(int)$set->id] = true;
                    $result[] = ['set' => $set, 'badge' => $badge];
                }
            };
            $best = function (callable $filter, callable $compare) use ($pool, &$taken): ?Set {
                $candidates = array_values(array_filter($pool, fn(Set $s) => !isset($taken[(int)$s->id]) && $filter($s)));
                usort($candidates, $compare);

                return $candidates[0] ?? null;
            };
            $byPieces = fn(Set $a, Set $b) => [(int)$b->pieces, (int)$b->id] <=> [(int)$a->pieces, (int)$a->id];
            $ppp = fn(Set $s) => (int)$s->price / (int)$s->pieces;
            $soon = date('Y-m-d', strtotime('+' . Set::RETIRING_SOON_DAYS . ' days'));

            $take($best(fn(Set $s) => true, $byPieces), 'biggest');
            $take($best(
                fn(Set $s) => (float)$s->rating >= 4.0,
                fn(Set $a, Set $b) => [(float)$b->rating, (int)$b->pieces] <=> [(float)$a->rating, (int)$a->pieces],
            ), 'top-rated');
            $take($best(
                fn(Set $s) => (int)$s->price > 0 && (int)$s->pieces >= 300,
                fn(Set $a, Set $b) => $ppp($a) <=> $ppp($b),
            ), 'best-ppp');
            $take($best(
                fn(Set $s) => (int)$s->price > 0 && $s->exit_date !== null && $s->exit_date <= $soon,
                fn(Set $a, Set $b) => [(string)$a->exit_date, -(int)$a->pieces] <=> [(string)$b->exit_date, -(int)$b->pieces],
            ), 'retiring');

            while (count($result) < $picks && ($set = $best(fn(Set $s) => (int)$s->price > 0, $byPieces)) !== null) {
                $take($set, (int)$set->age >= 18 ? 'collectors' : null);
            }
            $result = array_slice($result, 0, $picks);

            $newest = array_values(array_filter($pool, fn(Set $s) => !isset($taken[(int)$s->id])));
            usort($newest, fn(Set $a, Set $b) => [(string)$b->launch_date, (int)$b->id] <=> [(string)$a->launch_date, (int)$a->id]);

            return ['picks' => $result, 'news' => array_slice($newest, 0, $news)];
        }, $this->cacheTtlCatalog);
    }

    /**
     * @return SetMinifig[]
     */
    public function getFeaturedMinifigs(int $limit = 8): array
    {
        return $this->cached("homepage.featuredMinifigs.{$limit}", function () use ($limit) {
            $candidates = SetMinifig::find()
                ->alias('sm')
                ->select(['sm.*'])
                ->innerJoin(['s' => Set::tableName()], 's.id = sm.set_id')
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['not', ['sm.image' => null]])
                ->andWhere(['<>', 'sm.image', ''])
                ->andWhere(['or',
                            ['s.launch_date' => null],
                            ['<=', 's.launch_date', new Expression('CURDATE()')],
                ])
                ->orderBy(['sm.created_at' => SORT_DESC, 'sm.id' => SORT_DESC])
                ->limit($limit * 6)
                ->all();

            $seen = [];
            $picked = [];
            foreach ($candidates as $minifig) {
                $key = (string)$minifig->number;
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $picked[] = $minifig;
                if (count($picked) >= $limit) {
                    break;
                }
            }

            return $picked;
        }, $this->cacheTtlBranding);
    }

    /**
     * @return Set[]
     */
    public function getPersonalWishlistPreview(User $user, int $limit = 4): array
    {
        $userId = (int)$user->id;

        return $this->cached("homepage.personal.{$userId}.wishlist.{$limit}", function () use ($userId, $limit) {
            return Set::find()
                ->alias('s')
                ->innerJoin(['w' => Wishlist::tableName()], 'w.set_id = s.id')
                ->andWhere(['w.user_id' => $userId])
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->with(['mainImageRelation', 'theme', 'subtheme', 'setOffers', 'setPrices'])
                ->orderBy(['w.created_at' => SORT_DESC, 'w.id' => SORT_DESC])
                ->limit($limit)
                ->all();
        }, $this->cacheTtlPersonal);
    }

    /**
     * Sets recommended based on themes present in the user's collection and wishlist,
     * excluding sets the user already owns or has on their wishlist.
     *
     * Fallback: top-rated sets globally when the user has no behavioral data yet.
     *
     * @return Set[]
     */
    public function getPersonalRecommendations(User $user, int $limit = 12): array
    {
        $userId = (int)$user->id;

        return $this->cached("homepage.personal.{$userId}.recommendations.{$limit}", function () use ($userId, $limit) {
            $themeIds = (new \yii\db\Query())
                ->select(['s.theme_id'])
                ->from(['s' => Set::tableName()])
                ->innerJoin(['o' => OwnedSet::tableName()], 'o.set_id = s.id')
                ->where(['o.user_id' => $userId])
                ->andWhere(['not', ['s.theme_id' => null]])
                ->union(
                    (new \yii\db\Query())
                        ->select(['s2.theme_id'])
                        ->from(['s2' => Set::tableName()])
                        ->innerJoin(['w' => Wishlist::tableName()], 'w.set_id = s2.id')
                        ->where(['w.user_id' => $userId])
                        ->andWhere(['not', ['s2.theme_id' => null]])
                )
                ->column();

            $themeIds = array_values(array_unique(array_map('intval', $themeIds)));

            $excludedSetIds = (new \yii\db\Query())
                ->select(['o.set_id'])
                ->from(['o' => OwnedSet::tableName()])
                ->where(['o.user_id' => $userId])
                ->union(
                    (new \yii\db\Query())
                        ->select(['w.set_id'])
                        ->from(['w' => Wishlist::tableName()])
                        ->where(['w.user_id' => $userId])
                )
                ->column();
            $excludedSetIds = array_values(array_unique(array_map('intval', $excludedSetIds)));

            if (empty($themeIds)) {
                return $this->getTopRated($limit);
            }

            $query = Set::find()
                ->alias('s')
                ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
                ->andWhere(['s.theme_id' => $themeIds])
                ->with(['mainImageRelation', 'theme', 'subtheme', 'setOffers', 'setPrices'])
                ->orderBy(new Expression('s.rating IS NULL ASC, s.rating DESC, s.launch_date DESC, s.id DESC'))
                ->limit($limit);

            if (!empty($excludedSetIds)) {
                $query->andWhere(['not in', 's.id', $excludedSetIds]);
            }

            $items = $query->all();

            if (empty($items)) {
                return $this->getTopRated($limit);
            }

            return $items;
        }, $this->cacheTtlPersonal);
    }

    /**
     * @return array{sets_owned:int, pieces_total:int, top_theme:?Theme, wishlist_size:int}
     */
    public function getPersonalCollectionStats(User $user): array
    {
        $userId = (int)$user->id;

        return $this->cached("homepage.personal.{$userId}.stats", function () use ($userId): array {
            $ownedCount = (int)OwnedSet::find()
                ->alias('o')
                ->where(['o.user_id' => $userId])
                ->count('o.id');

            $piecesTotal = (int)Set::find()
                ->alias('s')
                ->innerJoin(['o' => OwnedSet::tableName()], 'o.set_id = s.id')
                ->where(['o.user_id' => $userId])
                ->andWhere(['not', ['s.pieces' => null]])
                ->sum('s.pieces');

            $wishlistSize = (int)Wishlist::find()
                ->alias('w')
                ->where(['w.user_id' => $userId])
                ->count('w.id');

            $topThemeId = (new \yii\db\Query())
                ->select(['s.theme_id'])
                ->from(['s' => Set::tableName()])
                ->innerJoin(['o' => OwnedSet::tableName()], 'o.set_id = s.id')
                ->where(['o.user_id' => $userId])
                ->andWhere(['not', ['s.theme_id' => null]])
                ->groupBy(['s.theme_id'])
                ->orderBy(new Expression('COUNT(*) DESC'))
                ->limit(1)
                ->scalar();

            $topTheme = null;
            if ($topThemeId !== false && $topThemeId !== null) {
                $topTheme = Theme::findOne((int)$topThemeId);
            }

            return [
                'sets_owned'    => $ownedCount,
                'pieces_total'  => $piecesTotal,
                'top_theme'     => $topTheme,
                'wishlist_size' => $wishlistSize,
            ];
        }, $this->cacheTtlPersonal);
    }
}
