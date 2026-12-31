<?php

use common\components\LargestSets;
use common\models\Set;
use common\schema\JsonLdRenderer;
use frontend\components\Helper;
use frontend\components\LangUrl;
use frontend\components\ReleasePage;
use frontend\components\SeoHelper;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * /lego/largest and /lego/largest/star-wars: top 25 by pieces, first three on cards, the rest in a table.
 *
 * @var View        $this
 * @var string|null $key  ranking key, null for all themes
 * @var Set[]       $sets biggest first
 */

$name = $key !== null ? LargestSets::RANKINGS[$key][0] : null;
$number = static fn(int $n): string => (string)Yii::$app->formatter->asInteger($n);
$setUrl = static fn(Set $s): string => LangUrl::to("/lego/{$s->slug}");
$rankingUrl = static fn(?string $k): string => Url::to($k === null ? ['/lego/lego/largest'] : ['/lego/lego/largest', 'key' => $k]);
$states = array_map(static fn(Set $s): string => LargestSets::state($s->launch_date, $s->exit_date, (int)$s->year), $sets);
$buyable = static fn(int $i): bool => $states[$i] === LargestSets::ON_SALE;
$badge = static function (int $i) use ($sets, $states): string {
    $set = $sets[$i];
    [$label, $modifier, $note] = match ($states[$i]) {
        LargestSets::ON_SALE  => [T::tr('In stores'), 'on', $set->exit_date ? T::tr('until {date}', ['date' => date('m.Y', strtotime((string)$set->exit_date))]) : null],
        LargestSets::RETIRED  => [T::tr('Retired {year}', ['year' => substr((string)$set->exit_date, 0, 4)]), 'off', null],
        LargestSets::UPCOMING => [T::tr('From {date}', ['date' => date('d.m.Y', strtotime((string)$set->launch_date))]), 'soon', null],
        default               => [null, null, null],
    };

    return $label === null ? '–' : Html::tag('span', Html::encode($label), ['class' => 'largest-state largest-state--' . $modifier])
        . ($note !== null ? ' ' . Html::tag('small', Html::encode($note), ['class' => 'largest-until']) : '');
};
$first = $sets[0];
$firstName = trim((string)$first->name);
$total = count($sets);

$route = $key === null ? ['/lego/lego/largest'] : ['/lego/lego/largest', 'key' => $key];
$title = $name === null ? T::tr('The largest LEGO sets') : T::tr('The largest LEGO {theme} sets', ['theme' => $name]);
$this->title = $name === null
    ? T::tr('The largest LEGO sets: top {n} by pieces - BrickAtlas', ['n' => $total])
    : T::tr('The largest LEGO {theme} sets: top {n} - BrickAtlas', ['theme' => $name, 'n' => $total]);
$description = SeoHelper::truncate(T::tr('Top {n} by number of pieces: {sets}. With prices and which ones you can still buy.', [
    'n' => $total, 'sets' => implode(', ', array_map(static fn(Set $s): string => trim((string)$s->name) . ' (' . $number((int)$s->pieces) . ')', array_slice($sets, 0, 2))),
]), 160);
$this->params['metaDescription'] = $description;
$this->params['canonicalUrl'] = SeoHelper::buildAbsoluteUrl($route);
$this->params['robots'] = 'index,follow';
$this->params['socialTitle'] = $title;
$this->params['socialDescription'] = $description;
$this->params['socialImage'] = $first->getDisplayMainImageUrl();
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
if ($key === null) {
    $this->params['breadcrumbs'][] = T::tr('Largest sets');
} else {
    $this->params['breadcrumbs'][] = ['label' => T::tr('Largest sets'), 'url' => ['/lego/lego/largest']];
    $this->params['breadcrumbs'][] = $name;
}
$this->params['fullWidth'] = true;

$this->registerCssFile('@web/css/gift-guide.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/releases.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/largest.css', ['depends' => [\frontend\assets\AppAsset::class]]);

$itemList = ['@type' => 'ItemList', 'name' => $title, 'numberOfItems' => $total, 'itemListOrder' => 'https://schema.org/ItemListOrderDescending', 'itemListElement' => []];
foreach ($sets as $i => $set) {
    $itemList['itemListElement'][] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => trim((string)$set->name), 'url' => LangUrl::to("/lego/{$set->slug}", true)];
}
$onSale = count(array_filter(array_keys($sets), $buyable));
$aside = '<div class="advent-countdown"><b>' . Html::encode($number((int)$first->pieces)) . '</b><span>' . Html::encode(T::tr('pieces in no. 1')) . '</span></div>';
?>

<?= JsonLdRenderer::render([$itemList]) ?>

<?= $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Ranking'),
        'title'           => $title,
        'intro'           => T::tr('Ranked by number of pieces, with the price and whether you can still buy the set.'),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'releases',
        'showBreadcrumbs' => true,
        'aside'           => $aside,
]) ?>

<div class="container gift-guide releases">
    <nav class="gift-hub-chips largest-nav" aria-label="<?= Html::encode(T::tr('Themes')) ?>">
        <a class="gift-hub-chip" href="<?= Html::encode($rankingUrl(null)) ?>"<?= $key === null ? ' aria-current="page"' : '' ?>><?= Html::encode(T::tr('All themes')) ?></a>
        <?php foreach (LargestSets::RANKINGS as $k => [$label]): ?>
            <a class="gift-hub-chip" href="<?= Html::encode($rankingUrl($k)) ?>"<?= $key === $k ? ' aria-current="page"' : '' ?>><?= Html::encode($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="release-intro mb-4">
        <p><?= Html::encode($name === null
                ? T::tr('The record belongs to {name}: {pieces} pieces.', ['name' => $firstName, 'pieces' => $number((int)$first->pieces)])
                : T::tr('The largest {theme} set is {name}: {pieces} pieces.', ['theme' => $name, 'name' => $firstName, 'pieces' => $number((int)$first->pieces)])) ?>
            <?= Html::encode(T::tr('We count the pieces in the box and leave out bundles and sets that were never sold.')) ?></p>
    </div>

    <?php if ($onSale > 0 && $onSale < $total): ?>
        <div class="retiring-filter" data-largest-filter hidden>
            <span role="group" aria-label="<?= Html::encode(T::tr('Availability')) ?>">
                <button type="button" data-show="all" aria-pressed="true"><?= Html::encode(T::tr('Whole ranking')) ?> <small><?= $total ?></small></button>
                <button type="button" data-show="on" aria-pressed="false"><?= Html::encode(T::tr('Only in stores')) ?> <small><?= $onSale ?></small></button>
            </span>
        </div>
    <?php endif; ?>

    <div class="largest-podium">
        <?php foreach (array_slice($sets, 0, 3) as $i => $set): ?>
            <a class="card" href="<?= Html::encode($setUrl($set)) ?>" data-buyable="<?= $buyable($i) ? 1 : 0 ?>">
                <span class="largest-rank"><?= $i + 1 ?></span>
                <img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt="<?= Html::encode(trim((string)$set->name)) ?>">
                <span class="card-body">
                    <span class="set-card-number text-muted"><?= Html::encode($set->theme->name . ' · ' . ReleasePage::number($set)) ?></span>
                    <b class="largest-name"><?= Html::encode(trim((string)$set->name)) ?></b>
                    <span class="largest-pieces"><b><?= Html::encode($number((int)$set->pieces)) ?></b> <?= Html::encode(T::tr('pcs')) ?></span>
                    <span class="largest-row"><span><?= Html::encode(ReleasePage::price($set) ?? '') ?></span><span><?= $badge($i) ?></span></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($total > 3): ?>
        <table class="advent-table largest-table">
            <thead>
            <tr>
                <th><span class="visually-hidden"><?= Html::encode(T::tr('Place')) ?></span></th>
                <th><?= Html::encode(T::tr('Set')) ?></th>
                <th class="release-num"><?= Html::encode(T::tr('Pieces')) ?></th>
                <th class="release-num largest-year"><?= Html::encode(T::tr('Set year')) ?></th>
                <th class="release-num"><?= Html::encode(T::tr('List price')) ?></th>
                <th><?= Html::encode(T::tr('Availability')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach (array_slice($sets, 3, null, true) as $i => $set): ?>
                <tr data-buyable="<?= $buyable($i) ? 1 : 0 ?>">
                    <td class="largest-place"><?= $i + 1 ?></td>
                    <td>
                        <a class="advent-name" href="<?= Html::encode($setUrl($set)) ?>">
                            <span class="advent-thumb"><img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt="" loading="lazy"></span>
                            <span><b><?= Html::encode(trim((string)$set->name)) ?></b> <small><?= Html::encode(($key === null ? $set->theme->name . ' · ' : '') . ReleasePage::number($set)) ?></small></span>
                        </a>
                    </td>
                    <td class="release-num"><b><?= Html::encode($number((int)$set->pieces)) ?></b></td>
                    <td class="release-num largest-year"><?= (int)$set->year ?></td>
                    <td class="release-num"><?= Html::encode(ReleasePage::price($set) ?? '–') ?></td>
                    <td><?= $badge($i) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p class="gift-guide-lead mt-3 mb-0">
        <?= Html::encode(ReleasePage::isEuro()
                ? T::tr('List prices are in euros, from LEGO.com in Germany. Shops set their own prices.')
                : T::tr('List prices are in US dollars, from LEGO.com in the US. Shops set their own prices.')) ?>
        <?= Html::encode(T::tr('Retirement dates are the planned ones.')) ?>
    </p>
    <?php if ($key !== null): ?>
        <p class="mt-2 mb-0"><a href="<?= Html::encode(LangUrl::to('/lego/theme/' . $first->theme->slug)) ?>"><?= Html::encode(T::tr('All LEGO {theme} sets', ['theme' => $first->theme->name])) ?></a></p>
    <?php endif; ?>
</div>
<?php
$this->registerJs(<<<'JS'
(function () {
    var filter = document.querySelector('[data-largest-filter]');
    if (!filter) return;
    filter.hidden = false;
    filter.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-show]');
        if (!button) return;
        filter.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
        document.querySelectorAll('[data-buyable]').forEach(function (el) {
            el.hidden = button.dataset.show === 'on' && el.dataset.buyable === '0';
        });
    });
})();
JS);
?>
