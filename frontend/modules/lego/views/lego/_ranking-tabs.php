<?php

use common\components\BestValueSets;
use common\components\LargestSets;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * Switch between the rankings, staying in the same theme when the other ranking has it.
 *
 * @var string      $active 'largest' or 'price-per-piece'
 * @var string|null $key
 */

$tabs = [
    'largest'         => [T::tr('Largest'), LargestSets::RANKINGS],
    'price-per-piece' => [T::tr('Best price per piece'), BestValueSets::RANKINGS],
];
?>
<ul class="nav nav-tabs mb-3">
    <?php foreach ($tabs as $action => [$label, $rankings]): ?>
        <li class="nav-item">
            <a class="nav-link<?= $action === $active ? ' active' : '' ?>"<?= $action === $active ? ' aria-current="page"' : '' ?>
               href="<?= Html::encode(Url::to(['/lego/lego/' . $action] + ($key !== null && isset($rankings[$key]) ? ['key' => $key] : []))) ?>"><?= Html::encode($label) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
