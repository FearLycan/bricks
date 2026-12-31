<?php

use common\components\IndexPolicy;
use common\components\Html;
use common\models\Set;
use common\models\SetReview;
use common\models\User;
use common\schema\builder\SetPageSchemaBuilder;
use common\schema\JsonLdRenderer;
use common\widgets\InlineScript;
use frontend\components\Helper;
use frontend\components\SeoHelper;
use frontend\components\T;
use yii\helpers\HtmlPurifier;
use yii\helpers\Url;
use yii\web\View;

/**
 * @var $this        View
 * @var $model       Set
 * @var $user        User|null
 * @var $reviewStats array
 * @var $reviewList  SetReview[]
 * @var $userReview  SetReview|null
 * @var $relatedSets Set[]
 * @var $giftGuide   array|null
 */

$relatedSets = $relatedSets ?? [];

if ($relatedSets) {
    $this->registerCssFile('@web/css/homepage.css', ['depends' => [\frontend\assets\AppAsset::class]]);
}

$reviewChoiceUrl = Url::to(['/review/default/choice-modal', 'setId' => (int)$model->id]);
$reviewAverage = $reviewStats['average'] ?? null;
$reviewCount = (int)($reviewStats['review_count'] ?? 0);

$buildRatingStars = static function (?float $score): array {
    if ($score === null) {
        return array_fill(0, 5, 'ph ph-star');
    }
    $value = max(0.0, min(10.0, $score)) / 2.0;
    $classes = [];
    for ($i = 1; $i <= 5; $i++) {
        if ($value >= $i) {
            $classes[] = 'ph-fill ph-star';
        } else if ($value >= $i - 0.5) {
            $classes[] = 'ph-fill ph-star-half';
        } else {
            $classes[] = 'ph ph-star';
        }
    }
    return $classes;
};
$ratingStarClasses = $buildRatingStars($reviewAverage !== null ? (float)$reviewAverage : null);

$this->title = SeoHelper::buildSetTitle($model);
$insights = \frontend\components\SetInsights::forSet($model);
$this->params['metaDescription'] = SeoHelper::buildSetDescription($model, $insights);
// Self-referencing canonical in the page's own language: hreflang
// alternates are ignored when a page canonicalises to another language.
$this->params['canonicalUrl'] = Url::to(['/lego/lego/view', 'modules' => 'lego', 'slug' => $model->slug], true);
$this->params['robots'] = IndexPolicy::forSet($model);
$this->params['ogType'] = 'product';
$this->params['socialImage'] = SeoHelper::buildAbsoluteUrl($model->getDisplayMainImageUrl());
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
$this->params['breadcrumbs'][] = ['label' => $model->theme->name, 'url' => ["/lego/theme/{$model->theme->slug}"]];

if ($model->subtheme) {
    $this->params['breadcrumbs'][] = ['label' => $model->subtheme->name, 'url' => ["/lego/theme/{$model->theme->slug}/{$model->subtheme->slug}"]];
}

$this->params['breadcrumbs'][] = SeoHelper::normalizeText($model->name);
$bestOffer = $model->getBestAlternativeOffer('USD');
$promoPriceUsd = $model->getFormattedPromotionalPrice('USD');
$basePriceUsd = $model->getFormattedPrice('USD');
$savingsPercent = $model->getPromotionalSavingsPercent('USD');
$bestOfferId = $bestOffer?->id;
$queueOfferImportModalUrl = Url::to(['/management/queue-offer-import-modal', 'setId' => (int)$model->id]);

?>

<?= JsonLdRenderer::render(SetPageSchemaBuilder::build($model, Url::current([], true))) ?>

<div class="lego-product-page">
    <div class="row g-4 product">
        <div class="col-lg-7 lego-set">
            <div class="lego-gallery-card">
                <div class="lego-gallery-main">
                    <?php if ($model->images && count($model->images) > 1): ?>
                        <button type="button" class="lego-gallery-nav lego-gallery-nav-prev"
                                id="legoGalleryPrev"
                                aria-label="<?= Html::encode(T::tr('Previous image')) ?>">
                            <i class="ph ph-caret-left"></i>
                        </button>
                    <?php endif; ?>

                    <?= Html::img($model->getDisplayMainImageUrl(), ['class' => 'lego-main-image', 'alt' => Html::encode($model->name), 'id' => 'legoMainImage', 'loading' => 'lazy']) ?>

                    <?php if ($model->images && count($model->images) > 1): ?>
                        <button type="button" class="lego-gallery-nav lego-gallery-nav-next"
                                id="legoGalleryNext"
                                aria-label="<?= Html::encode(T::tr('Next image')) ?>">
                            <i class="ph ph-caret-right"></i>
                        </button>
                    <?php endif; ?>
                </div>

                <?php if ($model->images): ?>
                    <div class="lego-gallery-thumbs is-collapsed" id="legoGalleryThumbs">
                        <?php foreach ($model->images as $image): ?>
                            <button class="lego-thumb <?= $model->getDisplayMainImage()?->id === $image->id ? 'is-active' : '' ?>" type="button" data-image-src="<?= Html::encode(Url::to($image->url)) ?>" aria-label="<?= Html::encode($model->name) ?>">
                                <?= Html::img(Url::to($image->url), ['alt' => Html::encode($model->name), 'loading' => 'lazy']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <button
                            type="button"
                            class="btn btn-link btn-sm px-0 mt-2 text-decoration-none lego-gallery-thumbs-toggle d-none"
                            id="legoGalleryThumbsToggle"
                            aria-expanded="false">
                        <span class="label-more"><?= T::tr('Show more') ?></span>
                        <span class="label-less"><?= T::tr('Show less') ?></span>
                    </button>
                <?php endif; ?>

            </div>
        </div>

        <div class="col-lg-5 lego-set-information">
            <div class="lego-info-card">
                <?php if ($model->isUpcoming()): ?>
                    <?= $this->render('_banner-upcoming', ['model' => $model]) ?>
                <?php elseif ($model->isRetiringSoon()): ?>
                    <?= $this->render('_banner-retiring', ['model' => $model]) ?>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <?= Html::a(Html::encode($model->theme->name), ["/lego/theme/{$model->theme->slug}"], [
                            'class' => 'badge rounded-pill text-bg-warning text-dark text-decoration-none',
                    ]) ?>
                    <?php if ($model->subtheme): ?>
                        <?= Html::a(Html::encode($model->subtheme->name), ["/lego/theme/{$model->theme->slug}/{$model->subtheme->slug}"], [
                                'class' => 'badge rounded-pill text-bg-light border text-decoration-none text-body',
                        ]) ?>
                    <?php endif; ?>
                    <span class="badge rounded-pill text-bg-primary">
                        <?= Html::encode($model->getThemeGroupNameOrDefault()) ?>
                    </span>
                </div>
                <h1 class="lego-title"><?= Html::encode($model->name) ?></h1>
                <div class="lego-set-number"><?= T::tr('Set') ?> #<?= Html::encode($model->getSetNumberText()) ?></div>
                <?php $collection = \common\components\SetCollections::forSet($model); ?>
                <?php if ($collection !== null): ?>
                    <p class="small mb-2">
                        <?= Html::encode(T::tr('Collection:')) ?>
                        <?= Html::a(Html::encode(\frontend\components\CollectionPage::name($collection['key'])), ['/lego/lego/collection', 'key' => $collection['key']]) ?>,
                        <?= Html::encode(T::tr('{k} of {n}', ['k' => $collection['position'], 'n' => $collection['total']])) ?>
                    </p>
                <?php endif; ?>

                <?php if ($reviewCount > 0): ?>
                    <a href="#reviews" class="lego-rating-badge js-tab-jump" data-tab-target="#reviews">
                        <span class="lego-rating-badge-score"><?= Html::encode(number_format((float)$reviewAverage, 2, '.', '')) ?></span>
                        <span class="lego-rating-badge-stars">
                            <?php foreach ($ratingStarClasses as $cls): ?>
                                <i class="<?= Html::encode($cls) ?>"></i>
                            <?php endforeach; ?>
                        </span>
                        <span class="text-body-secondary">
                            <?= T::tr('{n, plural, =1{# review} other{# reviews}}', ['n' => $reviewCount]) ?>
                        </span>
                    </a>
                <?php else: ?>
                    <?= Html::a(
                            T::tr('Be the first to rate this set'),
                            '#',
                            [
                                    'role'           => 'button',
                                    'data-modal-url' => $reviewChoiceUrl,
                                    'class'       => 'lego-rating-badge lego-rating-badge-empty js-load-modal',
                                    'data-target' => '#mainModal',
                            ]
                    ) ?>
                <?php endif; ?>

                <div class="lego-price">
                    <?php if ($basePriceUsd !== null && $promoPriceUsd !== null): ?>
                        <span class="text-body-secondary text-decoration-line-through me-2"><?= Html::encode($basePriceUsd) ?></span>
                        <?= Html::a(
                                '<span class="lego-price-current">' .
                                '<span class="text-success fw-bold lego-price-promo">' . Html::encode($promoPriceUsd) . '</span>' .
                                (($savingsPercent !== null && $savingsPercent > 0)
                                        ? '<span class="badge text-bg-danger">-' . Html::encode((string)$savingsPercent) . '%</span>'
                                        : '') .
                                '</span>',
                                '#alternative-offers',
                                ['class' => 'text-decoration-none js-smooth-scroll', 'data-scroll-target' => '#alternative-offers']
                        ) ?>
                    <?php else: ?>
                        <?= Html::encode($model->getFormattedLocalRetailPrice() ?? T::tr('Check price in store')) ?>
                    <?php endif; ?>
                </div>
                <?php if ($basePriceUsd !== null && $promoPriceUsd !== null): ?>
                    <div class="small text-body-secondary mb-2">
                        <?= T::tr('Compared with the official LEGO retail price.') ?>
                    </div>
                <?php endif; ?>

                <?php if ($bestOffer): ?>
                    <div class="small text-success mb-3">
                        
                        <?= T::tr('Best offer') ?>:
                        <strong><?= Html::encode($bestOffer->store->name ?? T::tr('Unknown store')) ?></strong>
                        (<?= Html::encode($bestOffer->getFormattedPriceOrDefault(T::tr('No price'))) ?>)
                    </div>
                <?php endif; ?>

                <div class="lego-quick-facts">
                    <div class="lego-quick-fact lego-quick-fact--third">
                        <span class="label"><?= T::tr('Age') ?></span>
                        <span class="value"><?= Html::encode($model->getAgeText()) ?></span>
                    </div>
                    <div class="lego-quick-fact lego-quick-fact--third">
                        <span class="label"><?= T::tr('Pieces') ?></span>
                        <span class="value"><?= Html::encode($model->getPiecesText()) ?></span>
                    </div>
                    <div class="lego-quick-fact lego-quick-fact--third">
                        <span class="label"><?= T::tr('Minifigures') ?></span>
                        <span class="value"><?= Html::encode($model->getMinifiguresText()) ?></span>
                    </div>
                    <div class="lego-quick-fact lego-quick-fact--half">
                        <span class="label"><?= T::tr('Launch date') ?></span>
                        <span class="value">
                            <?php if ($model->launch_date !== null): ?>
                                <?= Html::a(
                                        Html::encode(date('d.m.Y', strtotime($model->launch_date))),
                                        \common\components\ReleaseCalendar::has(substr((string)$model->launch_date, 0, 7))
                                                ? Url::to(['/lego/lego/release-month', 'month' => substr((string)$model->launch_date, 0, 7)])
                                                : Url::to([
                                                '/lego',
                                                'year'  => (int)date('Y', strtotime($model->launch_date)),
                                                'month' => (int)date('n', strtotime($model->launch_date)),
                                        ]),
                                        ['class' => 'text-decoration-none text-body']
                                ) ?>
                            <?php else: ?>
                                <?= Html::encode($model->getYearText()) ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="lego-quick-fact lego-quick-fact--half">
                        <span class="label"><?= T::tr('Exit date') ?></span>
                        <span class="value">
                            <?php if ($model->exit_date !== null): ?>
                                <?php $exitDate = Html::encode(date('d.m.Y', strtotime($model->exit_date))); $exitYear = (int)substr((string)$model->exit_date, 0, 4); ?>
                                <?= \common\components\RetirementCalendar::has($exitYear)
                                        ? Html::a($exitDate, ['/lego/lego/retiring-year', 'year' => $exitYear], ['class' => 'text-decoration-none text-body'])
                                        : $exitDate ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <?php if ($model->isLimitedRun()): ?>
                    <div class="lego-production-span">
                        <i class="ph ph-hourglass-medium" aria-hidden="true"></i>
                        <span class="date"><?= Html::encode(date('d.m.Y', strtotime($model->launch_date))) ?></span>
                        <span class="arrow" aria-hidden="true">→</span>
                        <span class="date"><?= Html::encode(date('d.m.Y', strtotime($model->exit_date))) ?></span>
                        <span class="duration">
                            · <?= T::tr('{n, plural, =1{# month of production} other{# months of production}}', ['n' => (int)$model->getProductionSpanMonths()]) ?>
                        </span>
                    </div>
                <?php endif; ?>

                <?php if ($model->tagModels): ?>
                    <div class="mb-3 lego-tags" data-lego-tags data-max-rows="2">
                        <h6 class="mb-2"><?= T::tr('Tags') ?></h6>
                        <div class="d-flex flex-wrap gap-2 lego-tags-list">
                            <?php foreach ($model->tagModels as $tagModel): ?>
                                <a href="<?= Url::to(['/lego/lego/tag', 'slug' => $tagModel->slug]) ?>" class="badge rounded-pill text-bg-secondary border text-decoration-none">
                                    <?= Html::encode($tagModel->name) ?>
                                    <?php if ($tagModel->sets_count): ?>
                                        <span class="badge rounded-pill bg-light text-dark ms-1"><?= $tagModel->sets_count ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn btn-link btn-sm p-0 mt-2 text-decoration-none lego-tags-toggle" hidden>
                            <span class="label-more"><?= T::tr('Show more') ?></span>
                            <span class="label-less"><?= T::tr('Show less') ?></span>
                        </button>
                    </div>
                <?php endif; ?>

                <div class="lego-side-actions">
                    <div class="lego-cta-group">
                        <?= Html::a(T::tr('Browse all sets'), ['/lego'], ['class' => 'btn btn-outline-secondary']) ?>
                        <?= Html::a(T::tr('Check official LEGO price'), "https://www.lego.com/search?q={$model->number}", [
                                'class'  => 'btn btn-lego lego-official-price',
                                // Counted by js/offer-tracking.js (POST /click, GA4 offer_click).
                                'data'   => ['set-id' => (int)$model->id, 'offer-set' => (string)$model->number],
                                'target' => '_blank',
                                'rel'    => 'noopener noreferrer',
                        ]) ?>
                        <?= Html::a(T::tr('Compare all offers'), '#alternative-offers', ['class' => 'btn btn-success js-smooth-scroll', 'data-scroll-target' => '#alternative-offers']) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 alternative-offers" id="alternative-offers">
            <div class="lego-details-card">
                <h2 class="h5 mb-3"><?= Html::encode(T::tr('Compare prices for {name}', ['name' => $model->name])) ?></h2>
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <h3 class="h6 mb-0 text-body-secondary"><?= T::tr('Offers from other stores') ?></h3>
                    <?php if ($user?->isAdmin()): ?>
                        <div class="d-flex gap-2">
                            <?= Html::a(T::tr('Add import link'), '#', [
                                    'role'           => 'button',
                                    'data-modal-url' => $queueOfferImportModalUrl,
                                    'class'       => 'btn btn-sm btn-outline-primary js-load-modal',
                                    'data-target' => '#mainModal',
                            ]) ?>
                            <?= Html::a(T::tr('Add offer'), Yii::$app->backendUrlManager->createAbsoluteUrl([
                                    '/admin/set-offer/create',
                                    'setId' => (int)$model->id,]), [
                                    'class'  => 'btn btn-sm btn-outline-secondary',
                                    'target' => '_blank',
                                    'rel'    => 'noopener noreferrer',
                            ]) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <p class="small text-body-secondary mb-3">
                    <?= T::tr('These offers can be lower than the official LEGO price. Marketplace listings may vary by seller, shipping cost, taxes, and stock availability.') ?>
                </p>
                <?php if ($model->setOffers): ?>
                    <div class="row row-cols-1 row-cols-lg-2 g-3">
                        <?php foreach ($model->setOffers as $offer): ?>
                            <?php $offerReviewsModalUrl = Url::to(['/lego/lego/offer-reviews-modal', 'setOfferId' => (int)$offer->id]); ?>
                            <div class="col">
                                <div class="card h-100 shadow-sm border-0 lego-offer-card<?= $bestOfferId !== null && $offer->id === $bestOfferId ? ' is-best-offer' : '' ?>">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start gap-3 lego-offer-layout">
                                            <?php if ($offer->image): ?>
                                                <div class="flex-shrink-0">
                                                    <?= Html::img($offer->image, [
                                                            'class'         => 'rounded border js-zoomable-image',
                                                            'alt'           => Html::encode($offer->getDisplayNameOrDefault($model->name)),
                                                            'loading'       => 'lazy',
                                                            'data-zoom-src' => $offer->image,
                                                            'style'         => 'width: 84px; height: 84px; object-fit: contain; background-color: #f8f9fa;',
                                                    ]) ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-start justify-content-between gap-3 lego-offer-head">
                                                    <div class="lego-offer-main">
                                                        <div class="fw-semibold d-flex align-items-center gap-2">
                                                            <?php if ($offer->store && $offer->store->logo): ?>
                                                                <?= Html::img($offer->store->logo, [
                                                                        'alt'     => Html::encode($offer->store->name ?? T::tr('Store logo')),
                                                                        'loading' => 'lazy',
                                                                        'style'   => 'width: 22px; height: 22px; object-fit: contain;',
                                                                ]) ?>
                                                            <?php endif; ?>
                                                            <?= Html::encode($offer->store->name ?? T::tr('Unknown store')) ?>
                                                        </div>
                                                        <div class="small text-body-secondary lego-offer-name">
                                                            <?= Html::encode($offer->getDisplayNameOrDefault($model->name)) ?>
                                                        </div>
                                                    </div>
                                                    <div class="text-end lego-offer-price">
                                                        <div class="d-flex align-items-center justify-content-end gap-2">
                                                            <div class="fw-bold"><?= Html::encode($offer->getFormattedPriceOrDefault(T::tr('No price'))) ?></div>
                                                            <?php if ($model->price !== null && $model->price > 0 && $offer->price !== null && $offer->price > 0 && strtoupper((string)$offer->currency_code) === 'USD' && $offer->price < $model->price): ?>
                                                                <?php $offerSavingsPercent = (int)round((($model->price - $offer->price) / $model->price) * 100); ?>
                                                                <span class="badge text-bg-dark">-<?= Html::encode((string)$offerSavingsPercent) ?>%</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="small text-body-secondary">
                                                            <?= T::tr('In stock') ?>
                                                        </div>
                                                        <div class="small text-body-secondary d-none">
                                                            <?= T::tr('Price per piece') ?>:
                                                            <?php if ($model->pieces && $model->pieces > 0 && $offer->price !== null): ?>
                                                                <?= Html::encode(Set::formatAmountFromCents((int)round($offer->price / $model->pieces), $offer->currency_code ?: 'USD')) ?>
                                                            <?php else: ?>
                                                                -
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="mt-3 d-flex gap-3 align-items-center flex-wrap lego-offer-meta">
                                                            <span class="badge text-bg-warning text-dark">
                                                                <i class="ph-fill ph-star me-1"></i>
                                                                <?= Html::encode(number_format((float)$offer->getDisplayRatingValue(), 1, '.', '')) ?>
                                                            </span>
                                                    <span class="small text-body-secondary">
                                                                <?= T::tr('Reviews') ?>: <?= Html::encode((string)$offer->getDisplayReviewCount()) ?>
                                                            </span>
                                                    <?= Html::a(T::tr('View reviews'), '#', [
                                                            'role'           => 'button',
                                                            'data-modal-url' => $offerReviewsModalUrl,
                                                            'class'       => 'btn btn-sm btn-outline-secondary js-load-modal',
                                                            'data-target' => '#mainModal',
                                                    ]) ?>
                                                    <?php if ($offer->url): ?>
                                                        <?= Html::a(T::tr('View offer'), $offer->url, [
                                                                'class'  => 'btn btn-sm btn-success ms-auto lego-offer-action',
                                                                'target' => '_blank',
                                                                // Affiliate links: "sponsored" per Google's link guidelines.
                                                                'rel'    => 'sponsored nofollow noopener noreferrer',
                                                                // Read by js/offer-tracking.js (POST /click, GA4 offer_click).
                                                                'data'   => [
                                                                        'offer-id'       => (int)$offer->id,
                                                                        'offer-store'    => $offer->store->name ?? '',
                                                                        'offer-set'      => (string)$model->number,
                                                                        'offer-price'    => $offer->price !== null ? number_format($offer->price / 100, 2, '.', '') : '',
                                                                        'offer-currency' => strtoupper((string)($offer->currency_code ?: 'USD')),
                                                                ],
                                                        ]) ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-body-secondary mb-0"><?= T::tr('No alternative offers available') ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($giftGuide)): ?>
            <div class="col-12">
                <?= $this->render('_gift-guide-box', ['box' => $giftGuide]) ?>
            </div>
        <?php endif; ?>

        <div class="col-12 lego-set-details">
            <div class="lego-details-card">
                <ul class="nav nav-tabs lego-tabs" id="legoProductTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <a class="nav-link active" id="overview-tab" data-bs-toggle="tab" href="#overview" role="tab" aria-controls="overview" aria-selected="true">
                            <?= T::tr('Overview') ?>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="details-tab" data-bs-toggle="tab" href="#details" role="tab" aria-controls="details" aria-selected="false">
                            <?= T::tr('Details') ?>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="reviews-tab" data-bs-toggle="tab" href="#reviews" role="tab" aria-controls="reviews" aria-selected="false">
                            <?= T::tr('Reviews <small>({n})</small>', ['n' => $reviewCount]) ?>
                        </a>
                    </li>
                    <li class="nav-item" role="presentation">
                        <a class="nav-link" id="minifigures-tab" data-bs-toggle="tab" href="#minifigures" role="tab" aria-controls="minifigures" aria-selected="false">
                            <?= T::tr('Minifigures <small>({n})</small>', ['n' => $model->minifigures]) ?>
                        </a>
                    </li>
                    <?php if ($model->setInstructions): ?>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link" id="instructions-tab" data-bs-toggle="tab" href="#instructions" role="tab" aria-controls="instructions" aria-selected="false">
                                <?= T::tr('Instructions <small>({n})</small>', ['n' => count($model->setInstructions)]) ?>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="tab-content pt-4" id="legoProductTabsContent">
                    <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab" tabindex="0">
                        <?php if ($insights !== null): ?>
                            <?= $this->render('_set-insights', ['model' => $model, 'insights' => $insights]) ?>
                        <?php endif; ?>
                        <p class="mb-0">
                            <?= T::tr('Discover') ?> <strong><?= Html::encode($model->name) ?></strong> <?= T::tr('from the') ?> <?= Html::encode($model->theme->name) ?> <?= T::tr('theme') ?>.
                            <?= T::tr('This set contains') ?> <strong><?= Html::encode($model->getPiecesText()) ?></strong> <?= T::tr('pieces and is designed for builders aged') ?>
                            <strong><?= Html::encode($model->getAgeText()) ?></strong>.
                        </p>
                        <?php if ($model->description): ?>
                            <div class="mt-3">
                                <?= HtmlPurifier::process($model->description) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="tab-pane fade" id="details" role="tabpanel" aria-labelledby="details-tab" tabindex="0">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="lego-meta-item"><span><?= T::tr('Theme') ?></span><strong><?= Html::encode($model->theme->name) ?></strong></div>
                                <div class="lego-meta-item"><span><?= T::tr('Theme group') ?></span><strong><?= Html::encode($model->getThemeGroupNameOrDefault()) ?></strong></div>
                                <div class="lego-meta-item"><span><?= T::tr('Subtheme') ?></span><strong><?= Html::encode($model->getSubthemeNameOrDefault()) ?></strong></div>
                                <div class="lego-meta-item"><span><?= T::tr('Availability') ?></span><strong><?= Html::encode($model->getAvailabilityText(T::tr('No data'))) ?></strong></div>
                                <div class="lego-meta-item"><span><?= T::tr('Launch date') ?></span><strong><?= Html::encode($model->launch_date !== null ? date('d.m.Y', strtotime($model->launch_date)) : T::tr('No data')) ?></strong></div>
                            </div>
                            <div class="col-md-6">
                                <div class="lego-meta-item"><span><?= T::tr('Set number') ?></span><strong><?= Html::encode($model->getSetNumberText()) ?></strong></div>
                                <div class="lego-meta-item"><span><?= T::tr('Pieces') ?></span><strong><?= Html::encode($model->getPiecesText()) ?></strong></div>
                                <div class="lego-meta-item"><span><?= T::tr('Minifigures') ?></span><strong><?= Html::encode($model->getMinifiguresText()) ?></strong></div>
                                <div class="lego-meta-item"><span><?= T::tr('Dimensions (H x W x D)') ?></span><strong><?= nl2br(Html::encode($model->getDimensionsDisplayText(T::tr('No dimensions available')))) ?></strong></div>
                                <div class="lego-meta-item"><span><?= T::tr('Exit date') ?></span><strong><?= Html::encode($model->exit_date !== null ? date('d.m.Y', strtotime($model->exit_date)) : T::tr('No data')) ?></strong></div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <h5 class="mb-3"><?= T::tr('Prices by country') ?></h5>
                            <?php if ($model->setPrices): ?>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0">
                                        <thead>
                                        <tr>
                                            <th><?= T::tr('Country') ?></th>
                                            <th><?= T::tr('Price') ?></th>
                                            <th><?= T::tr('Price per piece') ?></th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($model->setPrices as $setPrice): ?>
                                            <?php $setPriceCurrency = $setPrice->getCurrencyCode() ?? (string)$setPrice->country_code; ?>
                                            <tr>
                                                <td><?= Html::encode($setPrice->country_code) ?></td>
                                                <td><?= Html::encode(Set::formatAmountFromCents($setPrice->retail_price_cents, $setPriceCurrency)) ?></td>
                                                <td>
                                                    <?php if ($model->pieces && $model->pieces > 0): ?>
                                                        <?= Html::encode(Set::formatAmountFromCents((int)round($setPrice->retail_price_cents / $model->pieces), $setPriceCurrency)) ?>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-body-secondary mb-0"><?= T::tr('No prices available') ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="reviews" role="tabpanel" aria-labelledby="reviews-tab" tabindex="0">
                        <?= $this->render('@frontend/modules/review/views/default/_stats', [
                                'set'            => $model,
                                'stats'          => $reviewStats,
                                'reviews'        => $reviewList,
                                'userReview'     => $userReview,
                                'userMatchScore' => $userMatchScore ?? null,
                        ]) ?>
                    </div>
                    <?php if ($model->setInstructions): ?>
                        <div class="tab-pane fade" id="instructions" role="tabpanel" aria-labelledby="instructions-tab" tabindex="0">
                            <div class="mt-1">
                                <h5 class="mb-3"><?= T::tr('Building instructions') ?></h5>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach ($model->setInstructions as $instruction): ?>
                                        <li class="mb-2">
                                            <?= Html::a('<i class="ph ph-file-pdf me-2"></i>' . Html::encode($instruction->description ?: T::tr('Instruction PDF')),
                                                    $instruction->url, [
                                                            'class'  => 'text-decoration-none',
                                                            'target' => '_blank',
                                                            'rel'    => 'noopener noreferrer',
                                                    ]
                                            ) ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="tab-pane fade" id="minifigures" role="tabpanel" aria-labelledby="minifigures-tab" tabindex="0">
                        <div class="mt-1">
                            <h5 class="mb-3"><?= T::tr('Minifigures in this set') ?></h5>
                            <?php if ($model->setMinifigs): ?>
                                <div class="row row-cols-2 row-cols-lg-4 g-3">
                                    <?php foreach ($model->setMinifigs as $minifig): ?>
                                        <div class="col">
                                            <div class="card h-100 shadow-sm border-0">
                                                <?php if ($minifig->image): ?>
                                                    <a href="#" data-href="<?= $minifig->image ?>"
                                                       data-title="<?= Html::encode($minifig->name) ?>"
                                                       class="venobox" data-gall="minifig<?= $model->id ?>">
                                                        <?= Html::img($minifig->image, [
                                                                'class'         => 'card-img-top',
                                                                'alt'           => Html::encode($minifig->name),
                                                                'loading'       => 'lazy',
                                                                'data-zoom-src' => $minifig->image,
                                                                'style'         => 'height: 190px; object-fit: contain; background-color: #f8f9fa;',
                                                        ]) ?>
                                                    </a>
                                                <?php endif; ?>
                                                <div class="card-body d-flex flex-column">
                                                    <div class="fw-semibold mb-3">
                                                        <?= Html::a(Html::encode($minifig->name), ["/lego/minifig/{$minifig->number}"], ['class' => 'text-decoration-none']) ?>
                                                    </div>
                                                    <div class="mt-auto">
                                                        <span class="badge text-bg-primary"><?= T::tr('Qty') ?>: <?= Html::encode((string)$minifig->quantity) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-body-secondary mb-0"><?= T::tr('No minifigures available') ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($relatedSets)): ?>
    <?= $this->render('@frontend/modules/homepage/views/home/_section-slider', [
            'title' => T::tr('You may also like'),
            'items' => $relatedSets,
    ]) ?>
<?php endif; ?>

<div class="modal fade" id="imageZoomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 bg-transparent">
            <div class="modal-body p-0 text-center position-relative">
                <img id="imageZoomModalImage" src="" alt="" class="img-fluid rounded">
                <button id="imageZoomPrev" type="button" class="btn btn-light position-absolute top-50 start-0 translate-middle-y ms-2" aria-label="<?= Html::encode(T::tr('Previous image')) ?>">
                    <i class="ph ph-caret-left"></i>
                </button>
                <button id="imageZoomNext" type="button" class="btn btn-light position-absolute top-50 end-0 translate-middle-y me-2" aria-label="<?= Html::encode(T::tr('Next image')) ?>">
                    <i class="ph ph-caret-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<?php InlineScript::begin(); ?>
<script>
    (() => {
        const mainImage = document.getElementById('legoMainImage');
        const thumbnails = document.querySelectorAll('.lego-thumb');
        const zoomableImages = document.querySelectorAll('.js-zoomable-image');
        const tabTriggers = document.querySelectorAll('#legoProductTabs [data-bs-toggle="tab"]');
        const zoomModalElement = document.getElementById('imageZoomModal');
        const zoomModalImage = document.getElementById('imageZoomModalImage');
        const zoomPrev = document.getElementById('imageZoomPrev');
        const zoomNext = document.getElementById('imageZoomNext');
        const galleryThumbs = document.getElementById('legoGalleryThumbs');
        const galleryThumbsToggle = document.getElementById('legoGalleryThumbsToggle');
        const galleryPrev = document.getElementById('legoGalleryPrev');
        const galleryNext = document.getElementById('legoGalleryNext');
        const galleryMain = document.querySelector('.lego-gallery-main');
        if (typeof bootstrap !== 'undefined' && tabTriggers.length > 0) {
            const activateTabFromHash = () => {
                const {hash} = window.location;
                if (!hash) {
                    return;
                }

                const trigger = document.querySelector(`#legoProductTabs [href="${hash}"]`);
                if (trigger) {
                    bootstrap.Tab.getOrCreateInstance(trigger).show();
                }
            };

            tabTriggers.forEach((trigger) => {
                trigger.addEventListener('shown.bs.tab', () => {
                    const targetHash = trigger.getAttribute('href');
                    if (targetHash) {
                        history.replaceState(null, '', targetHash);
                    }
                });
            });

            activateTabFromHash();
            window.addEventListener('hashchange', activateTabFromHash);
        }

        document.querySelectorAll('.js-tab-jump').forEach((link) => {
            link.addEventListener('click', (event) => {
                const targetSelector = link.dataset.tabTarget || link.getAttribute('href');
                if (!targetSelector || !targetSelector.startsWith('#')) {
                    return;
                }
                const targetPane = document.querySelector(targetSelector);
                const trigger = document.querySelector(`#legoProductTabs [href="${targetSelector}"]`);
                if (!targetPane || !trigger || typeof bootstrap === 'undefined') {
                    return;
                }

                event.preventDefault();

                const scrollToPane = () => {
                    const menuHeight = (document.getElementById('menu-navbar')?.offsetHeight || 0) + 8;
                    const top = targetPane.getBoundingClientRect().top + window.pageYOffset - menuHeight;
                    window.scrollTo({top: top, behavior: 'smooth'});
                    if (history.replaceState) {
                        history.replaceState(null, '', targetSelector);
                    }
                };

                if (trigger.classList.contains('active')) {
                    scrollToPane();
                    return;
                }

                trigger.addEventListener('shown.bs.tab', scrollToPane, {once: true});
                bootstrap.Tab.getOrCreateInstance(trigger).show();
            });
        });

        if (zoomModalElement && zoomModalImage && zoomPrev && zoomNext && typeof bootstrap !== 'undefined') {
            const zoomModal = new bootstrap.Modal(zoomModalElement);
            let currentIndex = 0;
            let currentSources = [];

            const getImageSources = () => {
                const sources = [];
                zoomableImages.forEach((image) => {
                    const source = image.dataset.zoomSrc || image.getAttribute('src');
                    if (source && !sources.includes(source)) {
                        sources.push(source);
                    }
                });

                return sources;
            };

            const renderCurrentImage = () => {
                if (!currentSources[currentIndex]) {
                    return;
                }

                zoomModalImage.setAttribute('src', currentSources[currentIndex]);
                zoomPrev.disabled = currentSources.length <= 1;
                zoomNext.disabled = currentSources.length <= 1;
            };

            zoomableImages.forEach((image) => {
                image.addEventListener('click', () => {
                    const zoomSrc = image.dataset.zoomSrc || image.getAttribute('src');
                    if (!zoomSrc) {
                        return;
                    }

                    currentSources = getImageSources();
                    const clickedIndex = currentSources.indexOf(zoomSrc);
                    currentIndex = clickedIndex >= 0 ? clickedIndex : 0;
                    renderCurrentImage();
                    zoomModalImage.setAttribute('alt', image.getAttribute('alt') || '');
                    zoomModal.show();
                });
            });

            zoomPrev.addEventListener('click', () => {
                if (currentSources.length <= 1) {
                    return;
                }

                currentIndex = (currentIndex - 1 + currentSources.length) % currentSources.length;
                renderCurrentImage();
            });

            zoomNext.addEventListener('click', () => {
                if (currentSources.length <= 1) {
                    return;
                }

                currentIndex = (currentIndex + 1) % currentSources.length;
                renderCurrentImage();
            });

            zoomModalElement.addEventListener('keydown', (event) => {
                if (event.key === 'ArrowLeft') {
                    zoomPrev.click();
                }

                if (event.key === 'ArrowRight') {
                    zoomNext.click();
                }
            });
        }

        if (mainImage && thumbnails.length > 0) {
            const normalizeUrl = (value) => {
                if (!value) {
                    return '';
                }

                try {
                    return new URL(value, window.location.origin).href;
                } catch (error) {
                    return String(value);
                }
            };

            const getThumbnailSources = () => {
                return Array.from(thumbnails)
                    .map((thumbnail) => thumbnail.dataset.imageSrc || '')
                    .filter((source) => source !== '');
            };

            const setMainGalleryImage = (targetSrc) => {
                if (!targetSrc) {
                    return;
                }

                mainImage.setAttribute('src', targetSrc);
                mainImage.dataset.zoomSrc = targetSrc;

                const normalizedTarget = normalizeUrl(targetSrc);
                thumbnails.forEach((item) => {
                    item.classList.toggle('is-active', normalizeUrl(item.dataset.imageSrc || '') === normalizedTarget);
                });
            };

            thumbnails.forEach((thumbnail) => {
                thumbnail.addEventListener('click', () => {
                    const targetSrc = thumbnail.dataset.imageSrc;

                    setMainGalleryImage(targetSrc);
                });
            });

            const moveGalleryBy = (step) => {
                const sources = getThumbnailSources();
                if (sources.length < 2) {
                    return;
                }

                const currentSrc = normalizeUrl(mainImage.getAttribute('src') || '');
                const currentIndex = sources.findIndex((source) => normalizeUrl(source) === currentSrc);
                const safeIndex = currentIndex >= 0 ? currentIndex : 0;
                const nextIndex = (safeIndex + step + sources.length) % sources.length;
                setMainGalleryImage(sources[nextIndex]);
            };

            if (galleryPrev) {
                galleryPrev.addEventListener('click', () => {
                    moveGalleryBy(-1);
                });
            }

            if (galleryNext) {
                galleryNext.addEventListener('click', () => {
                    moveGalleryBy(1);
                });
            }

            if (galleryMain) {
                let touchStartX = 0;
                let touchStartY = 0;

                galleryMain.addEventListener('touchstart', (event) => {
                    const touch = event.changedTouches[0];
                    if (!touch) {
                        return;
                    }

                    touchStartX = touch.clientX;
                    touchStartY = touch.clientY;
                }, {passive: true});

                galleryMain.addEventListener('touchend', (event) => {
                    const touch = event.changedTouches[0];
                    if (!touch) {
                        return;
                    }

                    const deltaX = touch.clientX - touchStartX;
                    const deltaY = touch.clientY - touchStartY;
                    const absX = Math.abs(deltaX);
                    const absY = Math.abs(deltaY);
                    const swipeThreshold = 40;

                    if (absX < swipeThreshold || absX <= absY) {
                        return;
                    }

                    moveGalleryBy(deltaX < 0 ? 1 : -1);
                }, {passive: true});
            }
        }

        if (galleryThumbs && galleryThumbsToggle) {
            const refreshGalleryToggle = () => {
                const hasOverflow = galleryThumbs.scrollHeight > galleryThumbs.clientHeight + 1;
                galleryThumbsToggle.classList.toggle('d-none', !hasOverflow);
            };

            galleryThumbsToggle.addEventListener('click', () => {
                const isExpanded = galleryThumbs.classList.toggle('is-expanded');
                galleryThumbs.classList.toggle('is-collapsed', !isExpanded);
                galleryThumbsToggle.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
            });

            window.addEventListener('resize', refreshGalleryToggle);
            refreshGalleryToggle();
        }
    })();

    /* Tags list — collapse to N rows, reveal the toggle only on real overflow. */
    (function () {
        const DEFAULT_MAX_ROWS = 2;

        function apply(root, animate) {
            const list = root.querySelector('.lego-tags-list');
            const toggle = root.querySelector('.lego-tags-toggle');
            if (!list || !toggle) {
                return;
            }

            const tags = Array.prototype.slice.call(list.children);
            if (!tags.length) {
                return;
            }

            const maxRows = parseInt(root.getAttribute('data-max-rows'), 10) || DEFAULT_MAX_ROWS;

            // Measure with the height constraint lifted.
            list.style.maxHeight = '';
            const fullHeight = list.scrollHeight;
            const listTop = list.getBoundingClientRect().top;

            // A change in a tag's top edge marks the start of a new row.
            let lastRowTop = null;
            let rowCount = 0;
            let collapsedHeight = 0;
            tags.forEach((tag) => {
                const rect = tag.getBoundingClientRect();
                if (lastRowTop === null || rect.top - lastRowTop > 1) {
                    rowCount += 1;
                    lastRowTop = rect.top;
                }
                if (rowCount <= maxRows) {
                    collapsedHeight = Math.max(collapsedHeight, rect.bottom - listTop);
                }
            });

            const overflowing = rowCount > maxRows;
            toggle.hidden = !overflowing;
            if (!overflowing) {
                root.classList.remove('is-expanded');
                list.style.maxHeight = '';
                return;
            }

            const target = root.classList.contains('is-expanded') ? fullHeight : collapsedHeight;
            if (!animate) {
                list.style.transition = 'none';
            }
            list.style.maxHeight = target + 'px';
            if (!animate) {
                void list.offsetHeight; // flush reflow so the next change animates
                list.style.transition = '';
            }
        }

        document.querySelectorAll('[data-lego-tags]').forEach((root) => {
            const toggle = root.querySelector('.lego-tags-toggle');
            if (toggle) {
                toggle.addEventListener('click', () => {
                    root.classList.toggle('is-expanded');
                    apply(root, true);
                });
            }

            apply(root, false);

            let resizeTimer = null;
            window.addEventListener('resize', () => {
                window.clearTimeout(resizeTimer);
                resizeTimer = window.setTimeout(() => apply(root, false), 150);
            });

            // Web font swaps change tag widths, so the row count must be rechecked.
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => apply(root, false));
            }
        });
    })();
</script>
<?php InlineScript::end(); ?>
