<?php

namespace frontend\models\searches;

use common\enums\StatusEnum;
use common\models\OwnedSet;
use common\models\Set;
use common\models\Theme;
use common\models\User;
use frontend\components\T;
use Yii;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;
use yii\db\Query;

/**
 * SetSearch represents the model behind the search form of `common\models\Set`.
 */
class SetSearch extends Set
{
    public ?string $sort_option = null;
    public ?string $tag_slug = null;
    public ?string $availability = null;
    public $month = null;
    public $age_min = null;
    public $age_max = null;
    public $pieces_min = null;
    public $pieces_max = null;

    /**
     * {@inheritdoc}
     */
    public function rules(): array
    {
        return [
            [['id', 'theme_id', 'status', 'number_variant', 'minifigures', 'year', 'month', 'pieces', 'released', 'price', 'age', 'subtheme_id'], 'integer'],
            [['age_min', 'age_max', 'pieces_min', 'pieces_max'], 'integer'],
            [['number', 'name', 'slug', 'brickset_url', 'created_at', 'updated_at', 'sort_option', 'tag_slug', 'availability'], 'safe'],
            [['rating'], 'number'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function search(array $params): ActiveDataProvider
    {
        $query = Set::find()
            ->andFilterCompare('{{%set}}.status', StatusEnum::ACTIVE->value)
            //->andWhere(['not', ['{{%set}}.launch_date' => null]])
        ;

        $this->joinActiveTheme($query);

        $this->load($params);

        if (!$this->validate()) {
            return $this->buildQuery($query);
        }

        if ($this->subtheme_id) {
            $query->andWhere(['subtheme_id' => $this->subtheme_id]);
        }

        if ($this->theme_id && $this->subtheme_id) {
            $query->andWhere(['theme_id' => $this->theme_id]);
        }

        if ($this->theme_id && !$this->subtheme_id) {
            $activeThemeIds = Theme::find()->select('id')->where(['name' => $this->theme->name])->andWhere(['status' => StatusEnum::ACTIVE->value]);
            $query->andWhere([
                'or',
                ['theme_id' => $activeThemeIds],
                ['subtheme_id' => $activeThemeIds],
            ]);
        }

        $query->andFilterWhere([
            'year' => $this->year,
        ]);

        if ($this->month) {
            $query->andWhere(new Expression('MONTH({{%set}}.launch_date) = :month', [':month' => (int)$this->month]));
        }

        if ($this->age_min) {
            $query->andWhere(['>=', '{{%set}}.age', (int)$this->age_min]);
        }
        if ($this->age_max) {
            $query->andWhere(['<=', '{{%set}}.age', (int)$this->age_max]);
        }
        if ($this->pieces_min) {
            $query->andWhere(['>=', '{{%set}}.pieces', (int)$this->pieces_min]);
        }
        if ($this->pieces_max) {
            $query->andWhere(['<=', '{{%set}}.pieces', (int)$this->pieces_max]);
        }

        $this->applyNameFilter($query);

        if ($this->tag_slug) {
            $query->innerJoin('{{%set_tag}} st_tag', 'st_tag.set_id = {{%set}}.id')
                ->innerJoin('{{%tag}} t_tag', 't_tag.id = st_tag.tag_id')
                ->andWhere(['t_tag.slug' => $this->tag_slug]);
        }

        if ($this->availability) {
            $query->andWhere(['{{%set}}.availability' => $this->availability]);
        }

        $this->applySortOption($query);

        $this->applyHideOwnedFilter($query);

        return $this->buildQuery($query);
    }

    public static function getMonthOptions(): array
    {
        return [
            1  => T::tr('January'),
            2  => T::tr('February'),
            3  => T::tr('March'),
            4  => T::tr('April'),
            5  => T::tr('May'),
            6  => T::tr('June'),
            7  => T::tr('July'),
            8  => T::tr('August'),
            9  => T::tr('September'),
            10 => T::tr('October'),
            11 => T::tr('November'),
            12 => T::tr('December'),
        ];
    }

    /**
     * Sets with a known retirement date inside a configurable window from today.
     * Default matches Set::RETIRING_SOON_DAYS so the listing and the per-set banner
     * report the same "retiring soon" cohort.
     */
    public function searchRetiringSoon(int $windowDays = Set::RETIRING_SOON_DAYS): ActiveDataProvider
    {
        $query = Set::find()
            ->alias('s')
            ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
            ->andWhere(['not', ['s.exit_date' => null]])
            ->andWhere(['>=', 's.exit_date', new Expression('CURDATE()')])
            ->andWhere(['<=', 's.exit_date', new Expression('DATE_ADD(CURDATE(), INTERVAL :days DAY)', [':days' => $windowDays])])
            ->orderBy(['s.exit_date' => SORT_ASC, 's.id' => SORT_ASC]);

        $this->joinActiveTheme($query, 's');
        $this->applyHideOwnedFilter($query, 's');

        return new ActiveDataProvider([
            'query'      => $query,
            'pagination' => [
                'pageSize' => 48,
            ],
        ]);
    }

    public function searchPromo(): ActiveDataProvider
    {
        $subquery = '(SELECT o.set_id, MIN(o.price) as min_price FROM {{%set_offer}} o'
            . ' INNER JOIN {{%store}} st ON st.id = o.store_id AND st.status = ' . StatusEnum::ACTIVE->value
            . ' WHERE o.currency_code = \'USD\' AND o.price > 0 GROUP BY o.set_id)';

        $query = Set::find()
            ->alias('s')
            ->select(['s.*'])
            ->andWhere(['s.status' => StatusEnum::ACTIVE->value])
            ->andWhere(['not', ['s.price' => null]])
            ->andWhere(['>', 's.price', 0])
            ->innerJoin($subquery . ' so', 'so.set_id = s.id AND so.min_price < s.price')
            ->orderBy(new Expression('(s.price - so.min_price) / s.price DESC'));

        $this->joinActiveTheme($query, 's');

        $this->applyHideOwnedFilter($query, 's');

        return new ActiveDataProvider([
            'query'      => $query,
            'pagination' => [
                'pageSize'  => 48,
                'pageParam' => 'promo_page',
            ],
        ]);
    }

    private function applyHideOwnedFilter($query, string $alias = ''): void
    {
        if (Yii::$app->user->isGuest) {
            return;
        }

        /** @var User|null $identity */
        $identity = Yii::$app->user->identity;
        if (!$identity instanceof User || !$identity->shouldHideOwnedSets()) {
            return;
        }

        $setIdColumn = $alias ? "$alias.id" : '{{%set}}.id';
        $userId = (int)$identity->id;

        $ownedSubquery = (new Query())
            ->select('os.set_id')
            ->from(OwnedSet::tableName() . ' os')
            ->where(['os.user_id' => $userId]);

        $query->andWhere(['not in', $setIdColumn, $ownedSubquery]);
    }

    private function joinActiveTheme($query, string $setAlias = ''): void
    {
        $setRef = $setAlias ? "$setAlias.theme_id" : '{{%set}}.theme_id';
        $query->innerJoin('{{%theme}} t_theme', "t_theme.id = $setRef AND t_theme.status = " . StatusEnum::ACTIVE->value);
    }

    private function buildQuery($query): ActiveDataProvider
    {
        if (Set::showsEuroPrices()) {
            $query->with(['setPrices']); // one query instead of one per card
        }

        return new ActiveDataProvider([
            'query'      => $query,
            //'sort'  => ['defaultOrder' => ['year' => SORT_DESC, 'id' => SORT_ASC]], //moved to getSortOptions()
            'pagination' => [
                'pageSize' => 48,
            ],
        ]);
    }

    public function formName(): string
    {
        return '';
    }

    public static function getSortOptions(): array
    {
        return [
            'price_asc'            => T::tr('price: low to high'),
            'price_desc'           => T::tr('price: high to low'),
            'pieces_asc'           => T::tr('pieces: low to high'),
            'pieces_desc'          => T::tr('pieces: high to low'),
            'year_desc'            => T::tr('release year: newest'),
            'year_asc'             => T::tr('release year: oldest'),
            'name_asc'             => T::tr('set name: A-Z'),
            'name_desc'            => T::tr('set name: Z-A'),
            'price_per_piece_asc'  => T::tr('price/piece: low to high'),
            'price_per_piece_desc' => T::tr('price/piece: high to low'),
            'minifigures_asc'      => T::tr('minifigures: low to high'),
            'minifigures_desc'     => T::tr('minifigures: high to low'),
        ];
    }

    private function applyNameFilter($query, string $alias = ''): void
    {
        if (!$this->name) {
            return;
        }

        $col = fn(string $c) => $alias ? "$alias.$c" : "{{%set}}.$c";

        if (is_numeric($this->name)) {
            $query->andWhere([$col('number') => $this->name]);
        } else {
            $themeIdsQuery = Theme::find()
                ->alias('t')
                ->select('t.id')
                ->where(['like', 't.name', $this->name])
                ->andWhere(['t.status' => StatusEnum::ACTIVE->value]);

            $query->andWhere([
                'or',
                ['like', $col('name'), $this->name],
                [$col('theme_id') => $themeIdsQuery],
                [$col('subtheme_id') => $themeIdsQuery],
            ]);
        }
    }

    private function applySortOption($query): void
    {
        // The list price this language version shows (euros or US dollars).
        $price = Set::localPriceSql((string)array_key_first($query->getTablesUsedInFrom()));

        switch ($this->sort_option) {
            case 'price_asc':
                $query->orderBy(new Expression("{$price} IS NULL ASC, {$price} ASC, id ASC"));
                break;
            case 'price_desc':
                $query->orderBy(new Expression("{$price} IS NULL ASC, {$price} DESC, id ASC"));
                break;
            case 'pieces_asc':
                $query->orderBy(new Expression('pieces IS NULL ASC, pieces ASC, id ASC'));
                break;
            case 'pieces_desc':
                $query->orderBy(new Expression('pieces IS NULL ASC, pieces DESC, id ASC'));
                break;
            case 'year_desc':
                $query->orderBy(new Expression('year IS NULL ASC, year DESC, launch_date IS NULL ASC, launch_date DESC, id ASC'));
                break;
            case 'year_asc':
                $query->orderBy(new Expression('year IS NULL ASC, year ASC, launch_date IS NULL ASC, launch_date ASC, id ASC'));
                break;
            case 'name_asc':
                $query->orderBy(['name' => SORT_ASC, 'id' => SORT_ASC]);
                break;
            case 'name_desc':
                $query->orderBy(['name' => SORT_DESC, 'id' => SORT_ASC]);
                break;
            case 'price_per_piece_asc':
                $query->orderBy(new Expression("(pieces IS NULL OR pieces <= 0 OR {$price} IS NULL) ASC, CASE WHEN pieces > 0 THEN {$price} / pieces END ASC, id ASC"));
                break;
            case 'price_per_piece_desc':
                $query->orderBy(new Expression("(pieces IS NULL OR pieces <= 0 OR {$price} IS NULL) ASC, CASE WHEN pieces > 0 THEN {$price} / pieces END DESC, id ASC"));
                break;
            case 'minifigures_asc':
                $query->orderBy(new Expression('minifigures IS NULL ASC, minifigures ASC, id ASC'));
                break;
            case 'minifigures_desc':
                $query->orderBy(new Expression('minifigures IS NULL ASC, minifigures DESC, id ASC'));
                break;
            default:
                $query->orderBy(new Expression(
                    '{{%set}}.[[launch_date]] DESC, {{%set}}.[[id]] DESC'
                ));
                break;
        }
    }

    public function isMonthGroupedMode(): bool
    {
        return $this->sort_option === null || $this->sort_option === '';
    }
}
