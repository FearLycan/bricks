<?php

namespace frontend\modules\lego\controllers;

use frontend\components\CachedPage;
use frontend\components\GiftGuide;
use common\components\AccessControl;
use common\components\Controller;
use common\enums\StatusEnum;
use common\models\SearchWizardHash;
use common\models\Set;
use common\models\SetOffer;
use common\models\Store;
use common\models\SetMinifig;
use common\models\SetReview;
use common\models\SetTag;
use common\models\Tag;
use common\models\User;
use frontend\components\SeoHelper;
use frontend\models\searches\SetSearch;
use frontend\modules\lego\services\RelatedSetsService;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Query;

class LegoController extends Controller
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow'   => true,
                        'actions' => [
                            'index', 'view', 'minifig', 'offer-reviews-modal', 'promo', 'new', 'tag',
                            'magazines', 'exclusive', 'retiring-soon', 'audience', 'gift-guide', 'gifts', 'advent-calendars',
                            'releases', 'release-month', 'release-year', 'retiring-year', 'largest', 'price-per-piece', 'collections', 'collection',
                        ],
                        'roles'   => ['?', '@'],
                    ],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new SetSearch();
        $dataProvider = $searchModel->search($this->request->queryParams);

        $wizardData = null;
        $wizardHash = (string)($this->request->get('wizard') ?? '');
        if ($wizardHash !== '') {
            $wizardRecord = SearchWizardHash::findByHash($wizardHash);
            if ($wizardRecord !== null) {
                $wizardRecord->applyToQuery($dataProvider->query);
                $wizardData = $wizardRecord->getPublicData();
                $dataProvider->setTotalCount(null);
                if ($dataProvider->getPagination() !== false) {
                    $dataProvider->getPagination()->totalCount = $dataProvider->getTotalCount();
                }
            }
        }

        if (trim((string)$searchModel->name) !== '') {
            \frontend\components\TrafficRecorder::recordSearch((string)$searchModel->name, (int)$dataProvider->getTotalCount());
        }

        return $this->render('index', [
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
            'wizardData'   => $wizardData,
            'grouped'      => $searchModel->isMonthGroupedMode(),
        ]);
    }

    public function actionPromo(): string
    {
        $searchModel = new SetSearch();
        $dataProvider = $searchModel->searchPromo();

        return $this->render('promo', [
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionMagazines(): string
    {
        $searchModel = new SetSearch();
        $params = array_merge($this->request->queryParams, ['availability' => 'Magazine gift']);
        $dataProvider = $searchModel->search($params);

        return $this->render('magazines', [
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionExclusive(): string
    {
        $searchModel = new SetSearch();
        $params = array_merge($this->request->queryParams, ['availability' => 'LEGO exclusive']);
        $dataProvider = $searchModel->search($params);

        return $this->render('exclusive', [
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionAudience(string $slug): string
    {
        $config = SeoHelper::audiencePages()[$slug] ?? null;
        if ($config === null) {
            $this->notFound();
        }

        $searchModel = new SetSearch();
        $orTagSlug = $config['orTagSlug'] ?? null;

        if ($orTagSlug === null) {
            $params = array_merge($this->request->queryParams, $config['filters']);
            $dataProvider = $searchModel->search($params);
        } else {
            // Strip the audience-controlled filter keys from user query params so the
            // pretty URL stays authoritative, then re-apply them as an OR with a
            // tag-membership subquery. This captures sets that belong to the audience
            // by curation tag even when their `age` / `pieces` column is missing.
            $params = $this->request->queryParams;
            foreach (array_keys($config['filters']) as $key) {
                unset($params[$key]);
            }
            $dataProvider = $searchModel->search($params);

            $tagSetIds = (new Query())
                ->select('st.set_id')
                ->from(SetTag::tableName() . ' st')
                ->innerJoin(Tag::tableName() . ' t', 't.id = st.tag_id')
                ->where(['t.slug' => $orTagSlug, 't.status' => StatusEnum::ACTIVE->value]);

            $dataProvider->query->andWhere(['or',
                $this->buildAudienceFilterWhere($config['filters']),
                ['in', '{{%set}}.id', $tagSetIds],
            ]);
        }

        return $this->render('audience', [
            'slug'         => $slug,
            'config'       => $config,
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Compose an AND clause that mirrors what `SetSearch::search()` would apply for
     * the given audience filter set, so we can use it as one branch of an OR.
     *
     * @param array<string,int> $filters
     */
    private function buildAudienceFilterWhere(array $filters): array
    {
        $opMap = [
            'age_min'    => ['>=', 'age'],
            'age_max'    => ['<=', 'age'],
            'pieces_min' => ['>=', 'pieces'],
            'pieces_max' => ['<=', 'pieces'],
        ];

        $clauses = ['and'];
        foreach ($filters as $key => $value) {
            if (!isset($opMap[$key])) {
                continue;
            }
            [$op, $column] = $opMap[$key];
            $clauses[] = [$op, '{{%set}}.' . $column, (int)$value];
        }

        return $clauses;
    }

    public function actionRetiringSoon(): string
    {
        $searchModel = new SetSearch();
        $dataProvider = $searchModel->searchRetiringSoon();

        return $this->render('retiring-soon', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * This season's LEGO advent calendars side by side (/lego/advent-calendars).
     */
    public function actionAdventCalendars(): string
    {
        $year = \frontend\components\AdventCalendars::seasonYear();

        return $this->render('advent-calendars', [
            'year'      => $year,
            'calendars' => \frontend\components\AdventCalendars::load($year),
            'daysLeft'  => \frontend\components\AdventCalendars::daysToFirstDoor(),
        ]);
    }

    /** Sets in stores with the lowest list price per piece: /lego/price-per-piece and /lego/price-per-piece/technic. */
    public function actionPricePerPiece(?string $key = null): string
    {
        if ($key !== null && !isset(\common\components\BestValueSets::RANKINGS[$key])) {
            $this->notFound();
        }

        return CachedPage::render($this, 'price-per-piece', [$key], ['gift-guide.css', 'releases.css', 'largest.css'], function () use ($key): array {
            $ranking = \common\components\BestValueSets::ranking($key, Set::showsEuroPrices());
            if ($ranking['sets'] === []) {
                $this->notFound();
            }

            return ['key' => $key] + $ranking;
        });
    }

    /** Collections hub (/lego/collections). */
    public function actionCollections(): string
    {
        $collections = [];
        foreach (array_keys(\common\components\SetCollections::COLLECTIONS) as $key) {
            $collections[$key] = \common\components\SetCollections::sets($key);
        }

        return $this->render('collections', ['collections' => array_filter($collections)]);
    }

    /** Every set of a collection in order (/lego/collections/winter-village). */
    public function actionCollection(string $key): string
    {
        $sets = isset(\common\components\SetCollections::COLLECTIONS[$key]) ? \common\components\SetCollections::sets($key) : [];
        if ($sets === []) {
            $this->notFound();
        }

        return $this->render('collection', ['key' => $key, 'sets' => $sets]);
    }

    /** Top sets by number of pieces: /lego/largest and /lego/largest/star-wars. */
    public function actionLargest(?string $key = null): string
    {
        if ($key !== null && !isset(\common\components\LargestSets::RANKINGS[$key])) {
            $this->notFound();
        }

        return CachedPage::render($this, 'largest', [$key], ['gift-guide.css', 'releases.css', 'largest.css'], function () use ($key): array {
            $sets = \common\components\LargestSets::sets($key);
            if ($sets === []) {
                $this->notFound();
            }

            return ['key' => $key, 'sets' => $sets];
        });
    }

    /** Every set LEGO retires in a year, by theme (/lego/retiring/2027). */
    public function actionRetiringYear(int $year): string
    {
        if (!\common\components\RetirementCalendar::has($year)) {
            $this->notFound();
        }

        return CachedPage::render($this, 'retiring-year', [$year], ['gift-guide.css', 'releases.css'], static fn(): array => [
            'year'  => $year,
            'sets'  => \common\components\RetirementCalendar::sets($year),
            'years' => array_keys(\common\components\RetirementCalendar::years()),
        ]);
    }

    /** Months with a release list (/lego/releases), newest first. */
    public function actionReleases(): string
    {
        $months = array_reverse(\common\components\ReleaseCalendar::months(), true);
        $ids = array_merge([], ...array_column($months, 'covers'));

        return $this->render('releases', [
            'months' => $months,
            'covers' => $ids === [] ? [] : Set::find()->with(['mainImageRelation'])->where(['id' => $ids])->indexBy('id')->all(),
        ]);
    }

    /** What is known for a whole year: themes by month (/lego/releases/2027). */
    public function actionReleaseYear(int $year): string
    {
        $years = \common\components\ReleaseCalendar::years();
        if (!isset($years[$year])) {
            $this->notFound();
        }

        return CachedPage::render($this, 'release-year', [$year], ['gift-guide.css', 'releases.css'], static fn(): array => [
            'year'  => $year,
            'info'  => $years[$year],
            'sets'  => Set::find()->with(['theme', 'setPrices', 'mainImageRelation'])->where([
                'id' => array_merge($years[$year]['highlights'], array_column($years[$year]['themes'], 'top')),
            ])->indexBy('id')->all(),
            'years' => array_keys($years),
        ]);
    }

    /** Sets launched in one month, by theme (/lego/releases/2027-01). */
    public function actionReleaseMonth(string $month): string
    {
        if (!\common\components\ReleaseCalendar::has($month)) {
            $this->notFound();
        }

        return CachedPage::render($this, 'release-month', [$month], ['gift-guide.css', 'releases.css'], static fn(): array => [
            'month'      => $month,
            'sets'       => \common\components\ReleaseCalendar::sets($month),
            'neighbours' => \common\components\ReleaseCalendar::neighbours($month),
        ]);
    }

    /**
     * Hub listing every gift guide (/lego/gifts), with 3 sets per guide.
     */
    public function actionGifts(): string
    {
        $cards = [];
        foreach (GiftGuide::all() as $guide) {
            $cards[] = ['guide' => $guide, 'covers' => GiftGuide::coverSets($guide)];
        }

        return $this->render('gifts', ['cards' => $cards]);
    }

    /**
     * Hand-curated gift guide, e.g. /lego/gifts-for-teens (see GiftGuide).
     */
    public function actionGiftGuide(string $slug): string
    {
        $key = GiftGuide::SLUGS[$slug] ?? null;
        $guide = $key !== null ? GiftGuide::get($key) : null;
        if ($guide === null) {
            $this->notFound();
        }

        $numbers = [];
        $tagSlugs = [];
        foreach ($guide['sections'] as $section) {
            $numbers = array_merge($numbers, array_keys($section['sets']));
            $tagSlugs = array_merge($tagSlugs, $section['tags'] ?? []);
        }

        return $this->render('gift-guide', [
            'guide' => $guide,
            'sets'  => GiftGuide::loadSets(array_map('strval', $numbers)),
            'tags'  => GiftGuide::loadTags($tagSlugs),
        ]);
    }

    public function actionTag(string $slug): \yii\web\Response|string
    {
        $tag = Tag::findOne(['slug' => $slug, 'status' => StatusEnum::ACTIVE->value]);

        if ($tag === null && str_ends_with($slug, 'n') && strlen($slug) > 1) {
            // Legacy URL: the Brickset importer used to append a literal `|n` to
            // many tag names, which produced slugs like `rhinon`/`spider-mann`.
            // After the data cleanup those slugs are now canonical (`rhino`,
            // `spider-man`); 301 the old `+n` URL so existing inbound links and
            // Google's cached ranking transfer cleanly to the new slug.
            $cleanSlug = substr($slug, 0, -1);
            $cleanTag = Tag::findOne(['slug' => $cleanSlug, 'status' => StatusEnum::ACTIVE->value]);
            if ($cleanTag !== null) {
                return $this->redirect(['/lego/tag/' . $cleanSlug], 301);
            }
        }

        if ($tag === null) {
            $this->notFound();
        }

        $searchModel = new SetSearch();
        $params = array_merge($this->request->queryParams, ['tag_slug' => $slug]);
        $dataProvider = $searchModel->search($params);

        // A tag with no sets at all (no filters applied) is an empty page:
        // answer 404 instead of a noindexed 200 that Google reports as soft 404.
        if ((string)$this->request->getQueryString() === '' && (int)$dataProvider->getTotalCount() === 0) {
            $this->notFound();
        }

        return $this->render('tag', [
            'tag'          => $tag,
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionNew(): \yii\web\Response
    {
        $params = $this->request->queryParams;
        if (isset($params['new_page'])) {
            $params['page'] = $params['new_page'];
            unset($params['new_page']);
        }

        return $this->redirect(array_merge(['/lego'], $params), 301);
    }

    public function actionView(string $slug): string|\yii\web\Response
    {
        $model = $this->findSet($slug);
        if ($model === null) {
            // Old slug (set renamed): 301 to the current URL in the same language.
            $moved = \common\models\SetSlugHistory::findSet($slug);
            if ($moved !== null && $moved->slug) {
                return $this->redirect(['/lego/lego/view', 'modules' => 'lego', 'slug' => $moved->slug], 301);
            }
            $this->notFound();
        }
        if (ctype_digit($slug) && $model->slug && $model->slug !== $slug) {
            // /lego/75447 works, but the slug URL is the one to index.
            return $this->redirect(['/lego/lego/view', 'modules' => 'lego', 'slug' => $model->slug], 301);
        }
        $identity = $this->user->identity;

        $reviewStats = SetReview::getSetStats((int)$model->id);
        $reviewList = SetReview::find()
            ->with(['user', 'scores', 'answers'])
            ->where(['set_id' => (int)$model->id, 'status' => SetReview::STATUS_PUBLISHED])
            ->orderBy(['published_at' => SORT_DESC, 'id' => SORT_DESC])
            ->limit(10)
            ->all();

        $userReview = null;
        $userMatchScore = null;
        if (!Yii::$app->user->isGuest) {
            $userReview = SetReview::findByUserAndSet((int)Yii::$app->user->id, (int)$model->id);
            $userMatchScore = SetReview::getMatchScoreForSet((int)Yii::$app->user->id, (int)$model->id);
        }

        $relatedSets = (new RelatedSetsService())->getRelatedSets($model, 12);

        // "Recommended in our gift guide" box: only for sets the guide page
        // itself still lists (released, not past their exit date).
        $giftGuide = null;
        $retired = $model->exit_date !== null && $model->exit_date !== '' && $model->exit_date < date('Y-m-d');
        if ($model->isReleased() && !$retired) {
            $matches = GiftGuide::forSet((string)$model->number);
            if ($matches !== []) {
                $giftGuide = [
                    'guide'  => $matches[0]['guide'],
                    'text'   => $matches[0]['text'],
                    'covers' => GiftGuide::coverSets($matches[0]['guide'], 3, (string)$model->number),
                    'also'   => array_column(array_slice($matches, 1), 'guide'),
                ];
            }
        }

        return $this->render('view', [
            'model'          => $model,
            'user'           => $identity instanceof User ? $identity : null,
            'reviewStats'    => $reviewStats,
            'reviewList'     => $reviewList,
            'userReview'     => $userReview,
            'userMatchScore' => $userMatchScore,
            'relatedSets'    => $relatedSets,
            'giftGuide'      => $giftGuide,
        ]);
    }

    public function actionMinifig(string $number): string
    {
        $query = Set::find()
            ->alias('set')
            ->innerJoin(SetMinifig::tableName() . ' sm', 'sm.set_id = set.id')
            ->where(['sm.number' => $number])
            ->groupBy('set.id')
            ->orderBy(['set.year' => SORT_DESC, 'set.id' => SORT_DESC]);

        $dataProvider = new ActiveDataProvider([
            'query'      => $query,
            'pagination' => ['pageSize' => 24],
        ]);

        $minifigPreview = SetMinifig::find()
            ->select(['name', 'image'])
            ->where(['number' => $number])
            ->asArray()
            ->one();

        $minifigName = (string)($minifigPreview['name'] ?? '');
        $minifigImage = isset($minifigPreview['image']) ? (string)$minifigPreview['image'] : '';

        return $this->render('minifig', [
            'dataProvider' => $dataProvider,
            'number'       => $number,
            'name'         => $minifigName,
            'image'        => $minifigImage,
        ]);
    }

    public function actionOfferReviewsModal(int $setOfferId): string
    {
        $offer = SetOffer::find()
            ->alias('o')
            ->innerJoin(['st' => Store::tableName()], 'st.id = o.store_id AND st.status = ' . StatusEnum::ACTIVE->value)
            ->with(['setOfferReviews.setOfferReviewImages', 'store'])
            ->where(['o.id' => $setOfferId])
            ->one();

        if (!$offer) {
            $this->notFound();
        }

        $averageRating = $offer->getDisplayRatingValue();
        $reviewsTotal = $offer->getDisplayReviewCount();
        $ratingStarClasses = $offer->getRatingStarClasses($averageRating);
        $reviewImpressions = $offer->getReviewImpressions();

        return $this->renderAjax('_offer-reviews-modal', [
            'offer'             => $offer,
            'averageRating'     => $averageRating,
            'reviewsTotal'      => $reviewsTotal,
            'ratingStarClasses' => $ratingStarClasses,
            'reviewImpressions' => $reviewImpressions,
        ]);
    }

    private function findSet(string $slug): ?Set
    {
        $conditions = ['or', ['slug' => $slug]];
        if (ctype_digit($slug)) {
            $conditions[] = ['number' => (int)$slug];
        }

        return Set::find()
            ->with([
                'setOffers.store',
                'setOffers.setOfferReviews',
            ])
            ->where($conditions)
            ->one();
    }
}