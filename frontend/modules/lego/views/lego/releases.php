<?php

use common\models\Set;
use common\schema\JsonLdRenderer;
use frontend\components\Helper;
use frontend\components\ReleasePage;
use frontend\components\SeoHelper;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * /lego/releases: a card for every month that has a release list, newest first.
 *
 * @var View                                                                  $this
 * @var array<string, array{count: int, themes: string[], covers: int[]}>     $months
 * @var array<int, Set>                                                       $covers by set id
 */

$title = T::tr('New LEGO sets by month');
$description = T::tr('LEGO releases month by month: new and upcoming sets listed by theme, with pieces, age, list price and availability.');

$this->title = T::tr('New LEGO sets by month: releases and prices - BrickAtlas');
$this->params['metaDescription'] = $description;
$this->params['canonicalUrl'] = SeoHelper::buildAbsoluteUrl(['/lego/lego/releases']);
$this->params['robots'] = 'index,follow';
$this->params['socialTitle'] = $title;
$this->params['socialDescription'] = $description;
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
$this->params['breadcrumbs'][] = T::tr('Releases');
$this->params['fullWidth'] = true;

$this->registerCssFile('@web/css/gift-guide.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/releases.css', ['depends' => [\frontend\assets\AppAsset::class]]);

$position = 0;
$itemList = ['@type' => 'ItemList', 'name' => $title, 'itemListElement' => []];
foreach (array_keys($months) as $month) {
    $itemList['itemListElement'][] = [
        '@type'    => 'ListItem',
        'position' => ++$position,
        'name'     => T::tr('LEGO releases: {month}', ['month' => ReleasePage::monthName($month)]),
        'url'      => SeoHelper::buildAbsoluteUrl(['/lego/lego/release-month', 'month' => $month]),
    ];
}
$thisMonth = date('Y-m');
?>

<?= JsonLdRenderer::render([$itemList]) ?>

<?= $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Releases'),
        'title'           => $title,
        'intro'           => T::tr('Pick a month to see everything LEGO released or has announced for it, with prices and availability.'),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'releases',
        'showBreadcrumbs' => true,
]) ?>

<div class="container gift-hub releases">
    <div class="gift-hub-grid">
        <?php foreach ($months as $month => $info): ?>
            <a class="gift-hub-card release-month-card" href="<?= Html::encode(Url::to(['/lego/lego/release-month', 'month' => $month])) ?>">
                <span class="gift-hub-collage">
                    <?php foreach ($info['covers'] as $id): ?>
                        <?php if (isset($covers[$id])): ?>
                            <span><img src="<?= Html::encode($covers[$id]->getDisplayMainImageUrl()) ?>" alt="<?= Html::encode(trim((string)$covers[$id]->name)) ?>" loading="lazy"></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </span>
                <span class="gift-hub-body">
                    <?php if ($month > $thisMonth): ?>
                        <span class="gift-hub-age"><?= Html::encode(T::tr('Coming soon')) ?></span>
                    <?php endif; ?>
                    <span class="gift-hub-title"><?= Html::encode(ReleasePage::monthName($month, true)) ?></span>
                    <span class="gift-hub-teaser"><?= Html::encode(T::tr('{n, plural, =1{# set} other{# sets}}', ['n' => $info['count']]) . ': ' . implode(', ', $info['themes'])) ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
