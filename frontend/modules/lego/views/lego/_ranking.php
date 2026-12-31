<?php

use common\models\Set;
use frontend\components\LangUrl;
use frontend\components\ReleasePage;
use frontend\components\T;
use yii\helpers\Html;

/**
 * First three sets on cards, the rest in a table. Used by largest.php and price-per-piece.php.
 *
 * @var Set[]    $sets
 * @var bool     $showTheme theme name next to the number
 * @var callable $metric    fn(Set): [value, unit], shown big on the cards
 * @var callable $buyable   fn(int $i): bool, for the "only in stores" filter
 * @var callable $badge     fn(int $i): string, HTML
 * @var array<int, array{0: string, 1: string, 2: callable}> $columns label, cell class, fn(Set, int $i): string HTML
 */

$setUrl = static fn(Set $s): string => LangUrl::to("/lego/{$s->slug}");
?>
<div class="largest-podium">
    <?php foreach (array_slice($sets, 0, 3) as $i => $set): [$value, $unit] = $metric($set); ?>
        <a class="card" href="<?= Html::encode($setUrl($set)) ?>" data-buyable="<?= $buyable($i) ? 1 : 0 ?>">
            <span class="largest-rank"><?= $i + 1 ?></span>
            <img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt="<?= Html::encode(trim((string)$set->name)) ?>">
            <span class="card-body">
                <span class="set-card-number text-muted"><?= Html::encode($set->theme->name . ' · ' . ReleasePage::number($set)) ?></span>
                <b class="largest-name"><?= Html::encode(trim((string)$set->name)) ?></b>
                <span class="largest-pieces"><b><?= Html::encode($value) ?></b> <?= Html::encode($unit) ?></span>
                <span class="largest-row"><span><?= Html::encode(ReleasePage::price($set) ?? '') ?></span><span><?= $badge($i) ?></span></span>
            </span>
        </a>
    <?php endforeach; ?>
</div>

<?php if (count($sets) > 3): ?>
    <table class="advent-table largest-table">
        <thead>
        <tr>
            <th><span class="visually-hidden"><?= Html::encode(T::tr('Place')) ?></span></th>
            <th><?= Html::encode(T::tr('Set')) ?></th>
            <?php foreach ($columns as [$label, $class]): ?>
                <th<?= $class !== '' ? ' class="' . $class . '"' : '' ?>><?= Html::encode($label) ?></th>
            <?php endforeach; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach (array_slice($sets, 3, null, true) as $i => $set): ?>
            <tr data-buyable="<?= $buyable($i) ? 1 : 0 ?>">
                <td class="largest-place"><?= $i + 1 ?></td>
                <td>
                    <a class="advent-name" href="<?= Html::encode($setUrl($set)) ?>">
                        <span class="advent-thumb"><img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt="" loading="lazy"></span>
                        <span><b><?= Html::encode(trim((string)$set->name)) ?></b> <small><?= Html::encode(($showTheme ? $set->theme->name . ' · ' : '') . ReleasePage::number($set)) ?></small></span>
                    </a>
                </td>
                <?php foreach ($columns as [, $class, $cell]): ?>
                    <td<?= $class !== '' ? ' class="' . $class . '"' : '' ?>><?= $cell($set, $i) ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
