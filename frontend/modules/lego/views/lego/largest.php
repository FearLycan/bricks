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
$rankingUrl = static fn(?string $k): string => Url::to($k === null ? ['/lego/lego/largest'] : ['/lego/lego/largest', 'key' => $k]);
$states = array_map(static fn(Set $s): string => LargestSets::state($s->launch_date, $s->exit_date, (int)$s->year), $sets);
$buyable = static fn(int $i): bool => $states[$i] === LargestSets::ON_SALE;
$badge = static fn(int $i): string => ReleasePage::state($sets[$i], $states[$i]);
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
    <?= $this->render('_ranking-tabs', ['active' => 'largest', 'key' => $key]) ?>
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

    <?= $this->render('_ranking', [
            'sets'      => $sets,
            'showTheme' => $key === null,
            'metric'    => static fn(Set $set): array => [$number((int)$set->pieces), T::tr('pcs')],
            'buyable'   => $buyable,
            'columns'   => [
                [T::tr('Pieces'), 'release-num', static fn(Set $set): string => '<b>' . Html::encode($number((int)$set->pieces)) . '</b>'],
                [T::tr('Set year'), 'release-num largest-year', static fn(Set $set): string => (string)(int)$set->year],
                [T::tr('List price'), 'release-num', static fn(Set $set): string => Html::encode(ReleasePage::price($set) ?? '–')],
                [T::tr('Availability'), '', static fn(Set $set, int $i): string => $badge($i)],
            ],
            'badge'     => $badge,
    ]) ?>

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
