<?php

use common\components\Html;
use common\components\SetGallery;
use common\models\Set;
use frontend\assets\AppAsset;
use frontend\components\T;

/**
 * Photo gallery of a set: scrolling thumbnails beside one big photo, and a full-screen
 * view of all photos built by js/set-gallery.js.
 *
 * @var yii\web\View $this
 * @var Set          $model
 */

$this->registerCssFile('@web/css/set-gallery.css', ['depends' => [AppAsset::class]]);
$this->registerJsFile('@web/js/set-gallery.js', ['depends' => [AppAsset::class]]);

$items = SetGallery::items($model);
$total = count($items);
$mainUrl = $items[0]['url'] ?? $model->getDisplayMainImageUrl();
$labels = [
        'all'      => T::tr('All'),
        'photos'   => T::tr('All photos'),
        'photo'    => T::tr('Photo {n} of {total}', ['n' => '{n}', 'total' => '{total}']),
        'close'    => T::tr('Close'),
        'previous' => T::tr('Previous image'),
        'next'     => T::tr('Next image'),
        'groups'   => [
                SetGallery::PRODUCT   => T::tr('The set'),
                SetGallery::LIFESTYLE => T::tr('In action'),
                SetGallery::BOX       => T::tr('Box'),
                SetGallery::SIZE      => T::tr('Dimensions'),
        ],
];
?>
<div class="set-gallery<?= $total > 1 ? '' : ' set-gallery--single' ?>"
     data-name="<?= Html::encode($model->name) ?>"
     data-number="<?= Html::encode((string)$model->number) ?>"
     data-labels="<?= Html::encode(json_encode($labels, JSON_UNESCAPED_UNICODE)) ?>">
    <?php if ($total > 1): ?>
        <div class="set-gallery-rail">
            <?php foreach ($items as $i => $item): ?>
                <?php // A real link: without JavaScript it opens the full photo. ?>
                <a href="<?= Html::encode($item['url']) ?>"
                   class="set-gallery-thumb<?= $item['group'] === SetGallery::LIFESTYLE ? ' is-photo' : '' ?><?= $i === 0 ? ' is-active' : '' ?>"
                   data-group="<?= Html::encode($item['group']) ?>"
                   aria-label="<?= Html::encode(T::tr('Photo {n} of {total}', ['n' => $i + 1, 'total' => $total])) ?>">
                    <?= Html::img($item['thumb'], ['alt' => '', 'loading' => $i < 8 ? 'eager' : 'lazy', 'data-full' => $item['url']]) ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="set-gallery-stage">
        <?= Html::img($mainUrl, ['class' => 'set-gallery-image', 'alt' => $model->name, 'loading' => 'eager', 'fetchpriority' => 'high']) ?>
        <?php if ($total > 1): ?>
            <span class="set-gallery-count" aria-live="polite">1 / <?= $total ?></span>
            <button type="button" class="set-gallery-all">
                <i class="ph ph-squares-four" aria-hidden="true"></i><?= Html::encode(T::tr('Show all')) ?>
            </button>
            <button type="button" class="set-gallery-nav is-prev" aria-label="<?= Html::encode(T::tr('Previous image')) ?>"><i class="ph ph-caret-left" aria-hidden="true"></i></button>
            <button type="button" class="set-gallery-nav is-next" aria-label="<?= Html::encode(T::tr('Next image')) ?>"><i class="ph ph-caret-right" aria-hidden="true"></i></button>
        <?php endif; ?>
    </div>
</div>
