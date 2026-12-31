<?php

use common\models\Set;
use frontend\components\CollectionPage;
use frontend\components\Helper;
use frontend\components\SeoHelper;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * /lego/collections: a card per collection. Kept out of the index while there are only two.
 *
 * @var View                       $this
 * @var array<string, Set[]>       $collections key => sets, oldest first
 */

$title = T::tr('LEGO collections');
$this->title = $title . ' - BrickAtlas';
$this->params['metaDescription'] = T::tr('Collections LEGO adds to year after year: see every set in order and mark the ones you have.');
$this->params['canonicalUrl'] = SeoHelper::buildAbsoluteUrl(['/lego/lego/collections']);
$this->params['robots'] = count($collections) >= 4 ? 'index,follow' : 'noindex,follow';
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
$this->params['breadcrumbs'][] = T::tr('Collections');
$this->params['fullWidth'] = true;

$this->registerCssFile('@web/css/gift-guide.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/releases.css', ['depends' => [\frontend\assets\AppAsset::class]]);
?>

<?= $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Categories'),
        'title'           => $title,
        'intro'           => T::tr('Collections LEGO adds to year after year: see every set in order and mark the ones you have.'),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'releases',
        'showBreadcrumbs' => true,
]) ?>

<div class="container gift-hub releases">
    <div class="gift-hub-grid">
        <?php foreach ($collections as $key => $sets): ?>
            <a class="gift-hub-card release-month-card" href="<?= Html::encode(Url::to(['/lego/lego/collection', 'key' => $key])) ?>">
                <span class="gift-hub-collage">
                    <?php foreach (array_slice(array_reverse($sets), 0, 3) as $set): ?>
                        <span><img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt="<?= Html::encode(trim((string)$set->name)) ?>"></span>
                    <?php endforeach; ?>
                </span>
                <span class="gift-hub-body">
                    <span class="gift-hub-title"><?= Html::encode(CollectionPage::name($key)) ?></span>
                    <span class="gift-hub-teaser"><?= Html::encode(T::tr('{n, plural, =1{# set} other{# sets}}', ['n' => count($sets)]) . '. ' . CollectionPage::intro($key)) ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
