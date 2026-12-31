<?php

use common\components\ReleaseCalendar;
use common\models\Set;
use frontend\components\LangUrl;
use frontend\components\ReleasePage;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * Banner with the month's LEGO releases, in the place of the seasonal banner
 * (index.php renders it only when no seasonal event is on).
 *
 * @var View   $this
 * @var string $month      "2027-01", from ReleaseCalendar::featuredMonth()
 * @var int[]  $excludeIds sets already shown in the hero slider
 */

$info = ReleaseCalendar::months()[$month];
$sets = array_values(array_filter(ReleaseCalendar::sets($month), static fn(Set $s): bool => !in_array((int)$s->id, $excludeIds, true)));

$this->registerCssFile('@web/css/releases.css', ['depends' => [\frontend\assets\AppAsset::class]]);
ob_start();
?>
<div class="release-banner-sets">
    <?php foreach (ReleaseCalendar::pickHighlights($month, $sets) as $set): ?>
        <?php $price = ReleasePage::price($set); ?>
        <a href="<?= Html::encode(LangUrl::to("/lego/{$set->slug}")) ?>">
            <span class="release-banner-img"><img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt="" loading="lazy"></span>
            <b><?= Html::encode(trim((string)$set->name)) ?></b>
            <small><?= Html::encode($set->theme->name . ($price !== null ? ' · ' . $price : '')) ?></small>
        </a>
    <?php endforeach; ?>
</div>
<?php
echo $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Releases'),
        'title'           => T::tr('LEGO releases: {month}', ['month' => ReleasePage::monthName($month)]),
        'intro'           => T::tr('{n, plural, =1{# new set} other{# new sets}}, most of them from: {themes}.', ['n' => $info['count'], 'themes' => implode(', ', $info['themes'])]),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'releases',
        'showBreadcrumbs' => false,
        'headingTag'      => 'h2',
        'ctaUrl'          => Url::to(['/lego/lego/release-month', 'month' => $month]),
        'ctaLabel'        => T::tr('See the full list'),
        'aside'           => (string)ob_get_clean(),
]);
