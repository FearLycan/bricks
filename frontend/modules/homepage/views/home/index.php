<?php

use common\components\ReleaseCalendar;
use common\models\Theme;
use frontend\components\T;
use yii\web\View;

/**
 * @var View       $this
 * @var array      $heroSlides
 * @var array      $themeTiles
 * @var array      $themeCovers
 * @var array      $ageTiles
 * @var array      $newArrivals
 * @var array      $onSale
 * @var array      $topRated
 * @var array      $comingSoon
 * @var array      $forAdults
 * @var Theme|null $themeSpotlight
 * @var array      $spotlightSets
 * @var array|null $seasonalSpotlight
 * @var array      $featuredMinifigs
 * @var array      $wishlistPreview
 * @var array      $recommendations
 * @var array|null $collectionStats
 */

$this->title = T::tr('BrickAtlas - track LEGO® prices and find best deals');
$this->params['metaDescription'] = T::tr('Track LEGO prices and find deals on sets: daily price drops, sets retiring soon, exclusive releases and minifigures on BrickAtlas.');
$this->params['breadcrumbs'] = [];
$this->params['fullWidth'] = true;

$this->registerCssFile('@web/css/homepage.css', ['depends' => [\frontend\assets\AppAsset::class]]);

$isGuest = Yii::$app->user->isGuest;

// "See all" of the two release sliders: this month's list and the next month's list.
$releaseRoute = static fn(?string $month): ?array => $month !== null ? ['/lego/lego/release-month', 'month' => $month] : null;
$latestReleases = $releaseRoute(ReleaseCalendar::latestStarted());
$upcomingReleases = $releaseRoute(ReleaseCalendar::nextUpcoming());
// Releases banner: only while no seasonal event takes the place.
$featuredMonth = empty($seasonalSpotlight) ? ReleaseCalendar::featuredMonth() : null;
// "Coming soon" would list the same sets as a banner about a future month.
$showComingSoon = $featuredMonth === null || $featuredMonth <= date('Y-m');
?>

<div class="bricks-homepage">

    <h1 class="visually-hidden">
        <?= T::tr('Track LEGO{sup} prices and never miss a deal', ['sup' => '<sup>®</sup>']) ?>
    </h1>

    <?php if (!empty($heroSlides)): ?>
        <?= $this->render('_hero-carousel', ['slides' => $heroSlides]) ?>
    <?php else: ?>
        <section class="bricks-hero bricks-hero--placeholder">
            <div class="container">
                <div class="bricks-hero-content">
                    <p class="bricks-hero-eyebrow"><?= htmlspecialchars(Yii::$app->name, ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="bricks-hero-title h1">
                        <?= T::tr('Find the best deals on LEGO{sup} sets', ['sup' => '<sup>®</sup>']) ?>
                    </p>
                    <p class="bricks-hero-lead">
                        <?= htmlspecialchars(T::tr('A homepage built around your collection: themes, new arrivals and price drops, updated along with the catalog.'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?= $this->render('_section-nav') ?>

    <?= $this->render('_seasonal-spotlight', ['event' => $seasonalSpotlight]) ?>

    <?php if ($featuredMonth !== null): ?>
        <?= $this->render('_releases-banner', [
                'month'      => $featuredMonth,
                'excludeIds' => array_map(static fn($s): int => (int)$s->id, $heroSlides ?? []),
        ]) ?>
    <?php endif; ?>

    <?php // During the gift season the Christmas banner already holds the guide picker. ?>
    <?php if (!(($seasonalSpotlight['key'] ?? '') === 'christmas' && \frontend\components\GiftGuide::isGiftSeason())): ?>
        <?= $this->render('_gift-guides') ?>
    <?php endif; ?>

    <?php if (!$isGuest): ?>
        <?= $this->render('_personal-wishlist', ['items' => $wishlistPreview]) ?>
    <?php endif; ?>

    <?= $this->render('_section-slider', [
            'title'       => T::tr('New arrivals'),
            'sectionId'   => 'new-arrivals',
            'items'       => $newArrivals,
            'seeAllUrl'   => $latestReleases ?? ['/lego'],
            'seeAllLabel' => T::tr('See all'),
    ]) ?>

    <?= $this->render('_theme-tiles', [
            'themes' => $themeTiles,
            'covers' => $themeCovers,
            'title'  => T::tr('Shop by theme'),
    ]) ?>

    <?= $this->render('_age-tiles', ['tiles' => $ageTiles]) ?>

    <?= $this->render('_section-slider', [
            'title'         => T::tr('On sale'),
            'items'         => $onSale,
            'seeAllUrl'     => ['/lego/on-sale'],
            'seeAllLabel'   => T::tr('See all'),
            'modifierClass' => 'bricks-section--accent-sale',
    ]) ?>

    <?= $this->render('_theme-spotlight', ['theme' => $themeSpotlight, 'sets' => $spotlightSets]) ?>

    <?= $this->render('_section-slider', [
            'title' => T::tr('Top rated'),
            'items' => $topRated,
    ]) ?>

    <?php if (!$isGuest): ?>
        <?= $this->render('_personal-recommendations', ['items' => $recommendations]) ?>
    <?php endif; ?>

    <?= $this->render('_section-slider', [
            'title'     => T::tr('Coming soon'),
            'sectionId' => 'coming-soon',
            'items'     => $showComingSoon ? $comingSoon : [],
            'seeAllUrl' => $upcomingReleases,
    ]) ?>

    <?php // Set finder CTA below the lists: for people who scrolled and did not pick anything. ?>
    <?= $this->render('_wizard-cta') ?>

    <?= $this->render('_section-slider', [
            'title'     => T::tr('LEGO{sup} for adults', ['sup' => '<sup>®</sup>']),
            'sectionId' => 'for-adults',
            'items'     => $forAdults,
    ]) ?>

    <?= $this->render('_featured-minifigs', ['minifigs' => $featuredMinifigs]) ?>

    <?php if ($isGuest): ?>
        <?= $this->render('_guest-cta') ?>
    <?php else: ?>
        <?= $this->render('_personal-collection-stats', ['stats' => $collectionStats]) ?>
    <?php endif; ?>

</div>
