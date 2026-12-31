<?php

namespace common\models;

use common\enums\image\KindEnum;
use common\enums\image\TypeEnum;
use common\enums\StatusEnum;
use Yii;
use yii\behaviors\SluggableBehavior;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\BaseActiveRecord;
use yii\helpers\Json;
use yii\helpers\Url;

/**
 * This is the model class for table "{{%set}}".
 *
 * @property int              $id
 * @property string|null      $number
 * @property string|null      $name
 * @property string|null      $slug
 * @property int              $theme_id
 * @property int|null         $subtheme_id
 * @property int|null         $status
 * @property int|null         $number_variant
 * @property int|null         $minifigures
 * @property int|null         $year
 * @property int|null         $pieces
 * @property int|null         $released
 * @property string|null      $launch_date
 * @property string|null      $exit_date
 * @property float|null       $rating
 * @property int|null         $price
 * @property string|null      $brickset_url
 * @property int|null         $brickset_id
 * @property string|null      $dimensions
 * @property string|null      $availability
 * @property string|null      $description
 * @property int|null         $age
 * @property string           $created_at
 * @property string|null      $updated_at
 * @property string|null      $offer_discovery_checked_at
 *
 * @property SetImage[]       $images
 * @property SetMinifig[]     $setMinifigs
 * @property SetInstruction[] $setInstructions
 * @property SetOfferImport[] $setOfferImports
 * @property SetOffer[]       $setOffers
 * @property SetPrice[]       $setPrices
 * @property SetTag[]         $setTags
 * @property Tag[]            $tagModels
 * @property Theme            $theme
 * @property Theme|null       $subtheme
 */
class Set extends ActiveRecord
{
    public const RELATIONS_CACHE_DURATION = 600;

    /**
     * LEGO retires sets in two waves, 31 July and 31 December. 215 days always reach the next
     * one (1 January to 31 July is 212 at most); with 180 the lists were empty all January.
     */
    public const RETIRING_SOON_DAYS = 215;

    private ?SetImage $_mainImage = null;
    private bool $_mainImageResolved = false;

    /**
     * @return array
     */
    public function behaviors(): array
    {
        return [
            'timestamp' => [
                'class'      => TimestampBehavior::class,
                'attributes' => [
                    BaseActiveRecord::EVENT_BEFORE_INSERT => ['created_at'],
                    BaseActiveRecord::EVENT_BEFORE_UPDATE => ['updated_at'],
                ],
                'value'      => date("Y-m-d H:i:s"),
            ],
            'sluggable' => [
                'class'         => SluggableBehavior::class,
                'attribute'     => ['name', 'number'],
                'slugAttribute' => 'slug',
                'ensureUnique'  => false,
                'immutable'     => true,
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function tableName(): string
    {
        return '{{%set}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['theme_id'], 'required'],
            [['theme_id', 'subtheme_id', 'status', 'number_variant', 'minifigures', 'year', 'pieces', 'released', 'age', 'price', 'brickset_id'], 'integer'],
            [['rating'], 'number'],
            [['launch_date', 'exit_date'], 'date', 'format' => 'php:Y-m-d'],
            [['created_at', 'updated_at', 'offer_discovery_checked_at'], 'safe'],
            [['description'], 'string'],
            [['number'], 'string', 'max' => 30],
            [['name', 'slug', 'brickset_url', 'dimensions', 'availability'], 'string', 'max' => 255],
            [['theme_id'], 'exist', 'skipOnError' => true, 'targetClass' => Theme::class, 'targetAttribute' => ['theme_id' => 'id']],
            [['subtheme_id'], 'exist', 'skipOnError' => true, 'targetClass' => Theme::class, 'targetAttribute' => ['subtheme_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels(): array
    {
        return [
            'id'                         => 'ID',
            'number'                     => 'Number',
            'name'                       => 'Name',
            'slug'                       => 'Slug',
            'theme_id'                   => 'Theme ID',
            'subtheme_id'                => 'Subtheme ID',
            'status'                     => 'Status',
            'number_variant'             => 'Number Variant',
            'minifigures'                => 'Minifigures',
            'year'                       => 'Year',
            'pieces'                     => 'Pieces',
            'released'                   => 'Released',
            'launch_date'                => 'Launch Date',
            'exit_date'                  => 'Exit Date',
            'brickset_url'               => 'Brickset Url',
            'dimensions'                 => 'Dimensions',
            'availability'               => 'Availability',
            'description'                => 'Description',
            'age'                        => 'Age',
            'created_at'                 => 'Created At',
            'updated_at'                 => 'Updated At',
            'offer_discovery_checked_at' => 'Offer Discovery Checked At',
        ];
    }

    /**
     * Gets query for [[SetImages]].
     *
     * @return ActiveQuery
     */
    public function getImages(): ActiveQuery
    {
        return $this->hasMany(SetImage::class, ['set_id' => 'id'])->cache(self::RELATIONS_CACHE_DURATION);
    }

    /**
     * Gets query for [[SetPrices]].
     *
     * @return ActiveQuery
     */
    public function getSetPrices(): ActiveQuery
    {
        return $this->hasMany(SetPrice::class, ['set_id' => 'id'])->cache(self::RELATIONS_CACHE_DURATION);
    }

    /**
     * Gets query for [[SetMinifigs]].
     *
     * @return ActiveQuery
     */
    public function getSetMinifigs(): ActiveQuery
    {
        return $this->hasMany(SetMinifig::class, ['set_id' => 'id'])->cache(self::RELATIONS_CACHE_DURATION);
    }

    public function getSetInstructions(): ActiveQuery
    {
        return $this->hasMany(SetInstruction::class, ['set_id' => 'id'])
            ->cache(self::RELATIONS_CACHE_DURATION)
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);
    }

    /**
     * Gets query for [[SetOffers]].
     *
     * @return ActiveQuery
     */
    /**
     * Public-facing offers: only from stores with status ACTIVE.
     * Deactivating a store (e.g. AliExpress, which lists non-genuine bricks)
     * hides its offers from set pages, promotions, feeds and structured data.
     */
    public function getSetOffers(): ActiveQuery
    {
        return $this->hasMany(SetOffer::class, ['set_id' => 'id'])
            ->innerJoin(['offer_store' => Store::tableName()], 'offer_store.id = {{%set_offer}}.store_id')
            ->andWhere(['offer_store.status' => StatusEnum::ACTIVE->value])
            ->orderBy(['{{%set_offer}}.price' => SORT_ASC, '{{%set_offer}}.id' => SORT_ASC])
            ->cache(self::RELATIONS_CACHE_DURATION);
    }

    /**
     * Every offer regardless of store status. Admin/back-office use only.
     */
    public function getAllSetOffers(): ActiveQuery
    {
        return $this->hasMany(SetOffer::class, ['set_id' => 'id'])->orderBy(['price' => SORT_ASC, 'id' => SORT_ASC]);
    }

    public function getSetOfferImports(): ActiveQuery
    {
        return $this->hasMany(SetOfferImport::class, ['set_id' => 'id'])->orderBy(['id' => SORT_DESC])->cache(self::RELATIONS_CACHE_DURATION);
    }

    /**
     * Gets query for [[SetTags]].
     *
     * @return ActiveQuery
     */
    public function getSetTags(): ActiveQuery
    {
        return $this->hasMany(SetTag::class, ['set_id' => 'id'])->cache(self::RELATIONS_CACHE_DURATION);
    }

    /**
     * Gets query for related tag models.
     *
     * @return ActiveQuery
     */
    public function getTagModels(): ActiveQuery
    {
        return $this->hasMany(Tag::class, ['id' => 'tag_id'])->via('setTags')->cache(self::RELATIONS_CACHE_DURATION);
    }

    /**
     * Gets query for [[Theme]].
     *
     * @return ActiveQuery
     */
    public function getTheme(): ActiveQuery
    {
        return $this->hasOne(Theme::class, ['id' => 'theme_id'])->cache(self::RELATIONS_CACHE_DURATION);
    }

    /**
     * Gets query for [[Subtheme]].
     *
     * @return ActiveQuery
     */
    public function getSubtheme(): ActiveQuery
    {
        return $this->hasOne(Theme::class, ['id' => 'subtheme_id'])->cache(self::RELATIONS_CACHE_DURATION);
    }

    public function getMainImageRelation(): ActiveQuery
    {
        return $this->hasOne(SetImage::class, ['set_id' => 'id'])
            ->andOnCondition([
                'kind' => KindEnum::MAIN->value,
                'type' => TypeEnum::IMAGE->value,
            ])->cache(self::RELATIONS_CACHE_DURATION);
    }

    public function getMainImage(): ?SetImage
    {
        if ($this->_mainImageResolved) {
            return $this->_mainImage;
        }

        if ($this->isRelationPopulated('mainImageRelation')) {
            $this->_mainImage = $this->mainImageRelation;
            $this->_mainImageResolved = true;

            return $this->_mainImage;
        }

        $this->_mainImage = $this->mainImageRelation;
        $this->_mainImageResolved = true;

        return $this->_mainImage;
    }

    public function getDisplayMainImage(): ?SetImage
    {
        $mainImage = $this->getMainImage();
        if ($mainImage !== null) {
            return $mainImage;
        }

        if (isset($this->images[0])) {
            return $this->images[0];
        }

        return null;
    }

    public function getDisplayMainImageUrl(): string
    {
        $mainImage = $this->getDisplayMainImage();
        if ($mainImage !== null) {
            return Url::to($mainImage->url);
        }

        return 'https://placehold.co/1000x800?text=' . rawurlencode((string)$this->number);
    }

    /**
     * App language → ICU locale used for price formatting.
     */
    private const PRICE_LOCALES = [
        'en' => 'en_US',
        'pl' => 'pl_PL',
        'de' => 'de_DE',
        'fr' => 'fr_FR',
        'es' => 'es_ES',
        'it' => 'it_IT',
        'ja' => 'ja_JP',
    ];

    public static function formatAmountFromCents(int $amountInCents, string $currency = 'PLN'): string
    {
        $upper = strtoupper(trim($currency));
        if ($upper === '') {
            $upper = 'PLN';
        }

        // Prefer ICU so separators follow the visitor's language
        // ("$449.99" on /en, "449,99 $" on /fr, "449,99 zł" on /pl).
        if (class_exists(\NumberFormatter::class)) {
            $language = strtolower(substr((string)(Yii::$app->language ?? 'en'), 0, 2));
            $locale = self::PRICE_LOCALES[$language] ?? 'en_US';
            $formatter = new \NumberFormatter($locale, \NumberFormatter::CURRENCY);
            $formatted = $formatter->formatCurrency($amountInCents / 100, $upper);
            if ($formatted !== false) {
                return $formatted;
            }
        }

        // Fallback without ext-intl: dot decimals for $/£ markets, comma elsewhere.
        $amount = in_array($upper, ['USD', 'AUD', 'CAD', 'NZD', 'SGD', 'HKD', 'GBP', 'JPY', 'CNY'], true)
            ? number_format($amountInCents / 100, 2, '.', ',')
            : number_format($amountInCents / 100, 2, ',', ' ');

        return match ($upper) {
            'USD', 'AUD', 'CAD', 'NZD', 'SGD', 'HKD' => '$' . $amount,
            'EUR'         => '€' . $amount,
            'GBP'         => '£' . $amount,
            'JPY', 'CNY'  => '¥' . $amount,
            'PLN'         => $amount . ' zł',
            default       => $amount . ' ' . $upper,
        };
    }

    public function getFormattedPrice(string $currency = 'PLN'): ?string
    {
        if ($this->price === null) {
            return null;
        }

        return self::formatAmountFromCents($this->price, $currency);
    }

    /**
     * Site language → LEGO.com markets whose official price is shown on that
     * language version, first one with a price wins. Brickset only has Germany for
     * the euro area, so it stands in for the others. Languages without an entry (or
     * sets without data) fall back to the US price stored in `set.price`.
     */
    private const LANGUAGE_RETAIL_COUNTRIES = [
        'pl' => ['PL', 'DE'],
        'de' => ['DE'],
        'fr' => ['FR', 'DE'],
        'es' => ['ES', 'DE'],
        'it' => ['IT', 'DE'],
    ];

    /** Whether this language version shows LEGO list prices in euros (LEGO.com Germany). */
    public static function showsEuroPrices(): bool
    {
        return isset(self::LANGUAGE_RETAIL_COUNTRIES[strtolower(substr((string)(Yii::$app->language ?? 'en'), 0, 2))]);
    }

    /**
     * SQL for the list price in cents that this language version shows, for sorting and
     * filtering: euros with the US price as a fallback, or the US price.
     *
     * @param string $table quoted table name or alias of `set` in the query, e.g. "{{%set}}"
     */
    public static function localPriceSql(string $table = '{{%set}}'): string
    {
        if (!self::showsEuroPrices()) {
            return "{$table}.[[price]]";
        }

        return "COALESCE((SELECT sp_l.retail_price_cents FROM {{%set_price}} sp_l WHERE sp_l.set_id = {$table}.[[id]]"
            . " AND sp_l.country_code = 'DE' AND sp_l.retail_price_cents > 0 LIMIT 1), {$table}.[[price]])";
    }

    /**
     * Official LEGO retail price for the visitor's language version.
     *
     * @return array{cents:int, currency:string}|null
     */
    public function getLocalRetailPrice(): ?array
    {
        $language = strtolower(substr((string)(Yii::$app->language ?? 'en'), 0, 2));

        foreach (self::LANGUAGE_RETAIL_COUNTRIES[$language] ?? [] as $country) {
            foreach ($this->setPrices as $setPrice) {
                if (strtoupper((string)$setPrice->country_code) !== $country || (int)$setPrice->retail_price_cents <= 0) {
                    continue;
                }
                $currency = $setPrice->getCurrencyCode();
                if ($currency !== null) {
                    return ['cents' => (int)$setPrice->retail_price_cents, 'currency' => $currency];
                }
            }
        }

        if ($this->price !== null && $this->price > 0) {
            return ['cents' => (int)$this->price, 'currency' => 'USD'];
        }

        return null;
    }

    public function getFormattedLocalRetailPrice(): ?string
    {
        $price = $this->getLocalRetailPrice();

        return $price === null ? null : self::formatAmountFromCents($price['cents'], $price['currency']);
    }

    public function getFormattedPriceOrDefault(string $defaultText, string $currency = 'PLN'): string
    {
        $price = $this->getFormattedPrice($currency);
        if ($price !== null) {
            return $price;
        }

        return $defaultText;
    }

    public function getLowestAlternativeOfferPriceCents(string $currency = 'USD'): ?int
    {
        $normalizedCurrency = strtoupper(trim($currency));
        if ($normalizedCurrency === '') {
            $normalizedCurrency = 'USD';
        }

        $lowestPrice = null;
        foreach ($this->setOffers as $offer) {
            if (!$offer instanceof SetOffer) {
                continue;
            }

            if ($offer->price === null || $offer->price <= 0) {
                continue;
            }

            if (strtoupper((string)$offer->currency_code) !== $normalizedCurrency) {
                continue;
            }

            if ($lowestPrice === null || $offer->price < $lowestPrice) {
                $lowestPrice = (int)$offer->price;
            }
        }

        return $lowestPrice;
    }

    public function getPromotionalPriceCents(string $currency = 'USD'): ?int
    {
        if ($this->price === null || $this->price <= 0) {
            return null;
        }

        $lowestAlternativePrice = $this->getLowestAlternativeOfferPriceCents($currency);
        if ($lowestAlternativePrice === null || $lowestAlternativePrice >= $this->price) {
            return null;
        }

        return $lowestAlternativePrice;
    }

    public function getFormattedPromotionalPrice(string $currency = 'USD'): ?string
    {
        $promoPrice = $this->getPromotionalPriceCents($currency);
        if ($promoPrice === null) {
            return null;
        }

        return self::formatAmountFromCents($promoPrice, $currency);
    }

    public function getPromotionalSavingsPercent(string $currency = 'USD'): ?int
    {
        if ($this->price === null || $this->price <= 0) {
            return null;
        }

        $promoPrice = $this->getPromotionalPriceCents($currency);
        if ($promoPrice === null || $promoPrice >= $this->price) {
            return null;
        }

        return (int)round((($this->price - $promoPrice) / $this->price) * 100);
    }

    public function getBestAlternativeOffer(string $currency = 'USD'): ?SetOffer
    {
        $normalizedCurrency = strtoupper(trim($currency));
        if ($normalizedCurrency === '') {
            $normalizedCurrency = 'USD';
        }

        $bestOffer = null;
        foreach ($this->setOffers as $offer) {
            if (!$offer instanceof SetOffer) {
                continue;
            }

            if ($offer->price === null || $offer->price <= 0) {
                continue;
            }

            if (strtoupper((string)$offer->currency_code) !== $normalizedCurrency) {
                continue;
            }

            if ($bestOffer === null) {
                $bestOffer = $offer;
                continue;
            }

            if ($offer->price < $bestOffer->price) {
                $bestOffer = $offer;
                continue;
            }

            if ($offer->price === $bestOffer->price && (float)$offer->rating_value > (float)$bestOffer->rating_value) {
                $bestOffer = $offer;
                continue;
            }

            if (
                $offer->price === $bestOffer->price &&
                (float)$offer->rating_value === (float)$bestOffer->rating_value &&
                (int)$offer->review_count > (int)$bestOffer->review_count
            ) {
                $bestOffer = $offer;
            }
        }

        return $bestOffer;
    }

    public function getThemeGroupNameOrDefault(string $defaultText = '-'): string
    {
        if ($this->theme->group && $this->theme->group->name) {
            return $this->theme->group->name;
        }

        return $defaultText;
    }

    public function getSubthemeNameOrDefault(string $defaultText = '-'): string
    {
        if ($this->subtheme && $this->subtheme->name) {
            return $this->subtheme->name;
        }

        return $defaultText;
    }

    public function getAgeText(string $defaultText = '-'): string
    {
        if ($this->age) {
            return $this->age . '+';
        }

        return $defaultText;
    }

    public function getPiecesText(string $defaultText = '-'): string
    {
        if ($this->pieces !== null) {
            return (string)$this->pieces;
        }

        return $defaultText;
    }

    public function getMinifiguresText(string $defaultText = '-'): string
    {
        if ($this->minifigures !== null) {
            return (string)$this->minifigures;
        }

        return $defaultText;
    }

    public function getYearText(string $defaultText = '-'): string
    {
        if ($this->year !== null) {
            return (string)$this->year;
        }

        return $defaultText;
    }

    public function getSetNumberText(string $defaultText = '-'): string
    {
        if ($this->number !== null && $this->number !== '') {
            return $this->number;
        }

        return $defaultText;
    }

    public function getRebrickableSetNumber(): ?string
    {
        if ($this->number === null || $this->number === '') {
            return null;
        }

        $variant = $this->number_variant;
        if ($variant === null || $variant <= 0) {
            $variant = 1;
        }

        return "{$this->number}-{$variant}";
    }

    public function getAvailabilityText(string $defaultText = '-'): string
    {
        if ($this->availability !== null && $this->availability !== '') {
            return $this->availability;
        }

        return $defaultText;
    }

    public function getDimensionsDisplayText(string $defaultText = '-'): string
    {
        $dimensions = $this->getDimensionsData();
        if ($dimensions === null) {
            return $defaultText;
        }

        $heightCm = self::formatDimensionCm($dimensions['height_cm']);
        $widthCm = self::formatDimensionCm($dimensions['width_cm']);
        $depthCm = self::formatDimensionCm($dimensions['depth_cm']);

        $heightIn = (int)round($dimensions['height_cm'] / 2.54);
        $widthIn = (int)round($dimensions['width_cm'] / 2.54);
        $depthIn = (int)round($dimensions['depth_cm'] / 2.54);

        return "H: {$heightIn}\" ({$heightCm}cm) W: {$widthIn}\" ({$widthCm}cm) D: {$depthIn}\" ({$depthCm}cm)";
    }

    private function getDimensionsData(): ?array
    {
        if (!$this->dimensions) {
            return null;
        }

        try {
            $decoded = Json::decode($this->dimensions, true);
        } catch (\Throwable $exception) {
            return null;
        }

        if (!is_array($decoded)) {
            return null;
        }

        if (
            !isset($decoded['dimension1'], $decoded['dimension2'], $decoded['dimension3']) ||
            !is_numeric($decoded['dimension1']) ||
            !is_numeric($decoded['dimension2']) ||
            !is_numeric($decoded['dimension3'])
        ) {
            return null;
        }

        return [
            'height_cm' => (float)$decoded['dimension1'],
            'width_cm'  => (float)$decoded['dimension2'],
            'depth_cm'  => (float)$decoded['dimension3'],
        ];
    }

    private static function formatDimensionCm(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }

    public static function getAvailableYearsList(): array
    {
        return self::getCachedList('set.availableYearsList', static function (): array {
            $years = self::find()
                ->select(['year'])
                ->where(['not', ['year' => null]])
                ->distinct()
                ->orderBy(['year' => SORT_DESC])
                ->column();

            $years = array_map('intval', $years);

            return array_combine($years, $years) ?: [];
        });
    }

    public static function getAvailableThemesList(): array
    {
        return self::getCachedList('set.availableThemesList', static function (): array {
            $uniqueList = [];
            $seenNames = [];
            $themes = Theme::find()
                ->select(['id', 'name', 'parent_id'])
                ->where(['status' => StatusEnum::ACTIVE->value])
                ->orderBy(new \yii\db\Expression('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END ASC, name ASC, id ASC'))
                ->asArray()
                ->all();

            foreach ($themes as $theme) {
                $name = (string)$theme['name'];
                $normalizedName = mb_strtolower(trim($name), 'UTF-8');
                if (isset($seenNames[$normalizedName])) {
                    continue;
                }

                $seenNames[$normalizedName] = true;
                $uniqueList[(int)$theme['id']] = $name;
            }

            asort($uniqueList, SORT_NATURAL | SORT_FLAG_CASE);

            return $uniqueList;
        });
    }

    public static function getAvailableSubthemesList(): array
    {
        return self::getCachedList('set.availableSubthemesList', static function (): array {
            $subthemes = Theme::find()
                ->select(['id', 'name'])
                ->where('parent_id IS NOT NULL')
                ->orderBy(['name' => SORT_ASC])
                ->asArray()
                ->all();

            $list = [];
            foreach ($subthemes as $subtheme) {
                $list[(int)$subtheme['id']] = (string)$subtheme['name'];
            }

            return $list;
        });
    }

    public function isActive(): bool
    {
        return (int)$this->status === StatusEnum::ACTIVE->value;
    }

    public function getStatusLabel(string $defaultText = '-'): string
    {
        return StatusEnum::tryFrom((int)$this->status)?->label() ?? $defaultText;
    }

    public function getReleasedLabel(string $defaultText = '-'): string
    {
        if ($this->released === null) {
            return $defaultText;
        }

        return (int)$this->released === 1 ? 'Yes' : 'No';
    }

    /** New slug from name + number; the old one goes to set_slug_history (301 to the new URL). */
    public function rebuildSlug(): void
    {
        $old = $this->slug;
        $this->slug = null;
        $this->trigger(self::EVENT_BEFORE_VALIDATE);

        if ($this->slug !== null && $this->slug !== '') {
            $this->updateAttributes(['slug' => $this->slug]);
            if ($old !== $this->slug) {
                SetSlugHistory::record((int)$this->id, $old, $this->slug);
            }
        } else {
            $this->slug = $old;
        }
    }

    public function isReleased(): bool
    {
        if ($this->launch_date === null || $this->launch_date === '') {
            return true;
        }

        return strtotime($this->launch_date) <= strtotime(date('Y-m-d'));
    }

    public function isUpcoming(): bool
    {
        if ($this->launch_date === null || $this->launch_date === '') {
            return false;
        }

        return strtotime($this->launch_date) > strtotime(date('Y-m-d'));
    }

    public function getDaysUntilLaunch(): ?int
    {
        if ($this->launch_date === null || $this->launch_date === '') {
            return null;
        }

        $launch = strtotime($this->launch_date);
        $today = strtotime(date('Y-m-d'));
        if ($launch === false || $today === false) {
            return null;
        }

        $diff = (int)round(($launch - $today) / 86400);

        return $diff < 0 ? 0 : $diff;
    }

    public function getDaysUntilExit(): ?int
    {
        if ($this->exit_date === null || $this->exit_date === '') {
            return null;
        }

        $exit = strtotime($this->exit_date);
        $today = strtotime(date('Y-m-d'));
        if ($exit === false || $today === false) {
            return null;
        }

        $diff = (int)round(($exit - $today) / 86400);

        return $diff < 0 ? null : $diff;
    }

    public function isRetiringSoon(int $thresholdDays = self::RETIRING_SOON_DAYS): bool
    {
        if ($this->isUpcoming()) {
            return false;
        }

        $days = $this->getDaysUntilExit();

        return $days !== null && $days <= $thresholdDays;
    }

    public function getProductionSpanDays(): ?int
    {
        if ($this->launch_date === null || $this->launch_date === ''
            || $this->exit_date === null || $this->exit_date === '') {
            return null;
        }

        $launch = strtotime($this->launch_date);
        $exit = strtotime($this->exit_date);
        if ($launch === false || $exit === false || $exit <= $launch) {
            return null;
        }

        return (int)round(($exit - $launch) / 86400);
    }

    public function getProductionSpanMonths(): ?int
    {
        $days = $this->getProductionSpanDays();
        if ($days === null) {
            return null;
        }

        return max(1, (int)round($days / 30.44));
    }

    public function isLimitedRun(int $thresholdDays = 365): bool
    {
        $days = $this->getProductionSpanDays();

        return $days !== null && $days <= $thresholdDays;
    }


    private static function getCachedList(string $cacheKey, callable $resolver, int $duration = 3600): array
    {
        $result = Yii::$app->cache->getOrSet($cacheKey, $resolver, $duration);

        return is_array($result) ? $result : [];
    }
}
