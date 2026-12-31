<?php

use frontend\components\GiftGuide;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * Homepage strip linking to the gift guides, side by side. In November and
 * December before Christmas all of them, the rest of the year two plus a link to the hub.
 *
 * @var View $this
 */

$guides = GiftGuide::all();
$allGuides = date('n') === '11' || GiftGuide::isGiftSeason();
if (!$allGuides) {
    $guides = array_filter($guides, static fn(array $g): bool => in_array($g['slug'], ['gifts-for-kids', 'gifts-for-adults'], true));
}
if ($guides === []) {
    return;
}
?>

<section class="bricks-section bricks-section--gift-guides" id="gift-ideas">
    <div class="container">
        <?php if (!$allGuides): ?>
            <div class="d-flex align-items-end justify-content-between mb-3 gap-3 flex-wrap">
                <h2 class="bricks-section-title mb-0"><?= Html::encode(T::tr('Gift ideas')) ?></h2>
                <a href="<?= Html::encode(Url::to(['/lego/lego/gifts'])) ?>" class="bricks-section-see-all">
                    <?= Html::encode(T::tr('All gift guides')) ?>
                    <i class="ph ph-arrow-right ms-1"></i>
                </a>
            </div>
        <?php endif; ?>
        <div class="bricks-gift-guides">
            <?php foreach ($guides as $guide): ?>
                <a class="bricks-gift-guide-strip"
                   href="<?= Html::encode(Url::to(['/lego/lego/gift-guide', 'slug' => $guide['slug']])) ?>">
                    <span class="bricks-gift-guide-strip-content">
                        <span class="bricks-gift-guide-strip-eyebrow"><?= Html::encode(T::tr('Gift guide')) ?></span>
                        <span class="bricks-gift-guide-strip-title"><?= Html::encode($guide['title']) ?></span>
                        <span class="bricks-gift-guide-strip-lead"><?= Html::encode($guide['teaser']) ?></span>
                    </span>
                    <span class="bricks-gift-guide-strip-action">
                        <?= Html::encode(T::tr('See the guide')) ?>
                        <i class="ph ph-arrow-right" aria-hidden="true"></i>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
