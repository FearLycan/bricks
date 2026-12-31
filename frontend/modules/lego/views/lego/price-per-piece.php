<?php

use common\components\BestValueSets;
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
 * /lego/price-per-piece and /lego/price-per-piece/technic: sets in stores, cheapest per piece first.
 *
 * @var View              $this
 * @var string|null       $key      ranking key, null for all themes
 * @var Set[]             $sets
 * @var array<int, float> $perPiece by set id
 * @var float             $average
 * @var int               $compared
 */

$name = $key !== null ? BestValueSets::RANKINGS[$key][0] : null;
$total = count($sets);
$formatter = Yii::$app->formatter;
$money = static fn(float $x): string => ReleasePage::isEuro() ? $formatter->asDecimal($x, 3) . "\u{00A0}€" : '$' . $formatter->asDecimal($x, 3);
$setPrice = static fn(Set $s): string => $money($perPiece[(int)$s->id]);
$until = static fn(int $i): string => $sets[$i]->exit_date ? date('m.Y', strtotime((string)$sets[$i]->exit_date)) : T::tr('no date');

$route = ['/lego/lego/price-per-piece'] + ($key === null ? [] : ['key' => $key]);
$title = $name === null ? T::tr('LEGO sets with the best price per piece') : T::tr('LEGO {theme} sets with the best price per piece', ['theme' => $name]);
$this->title = $name === null
    ? T::tr('Best LEGO price per piece: top {n} in stores - BrickAtlas', ['n' => $total])
    : T::tr('Best LEGO {theme} price per piece: top {n} - BrickAtlas', ['theme' => $name, 'n' => $total]);
$description = SeoHelper::truncate(T::tr('Sets in stores with the lowest list price per piece: {sets}. The average is {average}.', [
    'sets'    => implode(', ', array_map(static fn(Set $s): string => trim((string)$s->name) . ' (' . $setPrice($s) . ')', array_slice($sets, 0, 2))),
    'average' => $money($average),
]), 160);
$this->params['metaDescription'] = $description;
$this->params['canonicalUrl'] = SeoHelper::buildAbsoluteUrl($route);
$this->params['robots'] = 'index,follow';
$this->params['socialTitle'] = $title;
$this->params['socialDescription'] = $description;
$this->params['socialImage'] = $sets[0]->getDisplayMainImageUrl();
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
if ($key === null) {
    $this->params['breadcrumbs'][] = T::tr('Best price per piece');
} else {
    $this->params['breadcrumbs'][] = ['label' => T::tr('Best price per piece'), 'url' => ['/lego/lego/price-per-piece']];
    $this->params['breadcrumbs'][] = $name;
}
$this->params['fullWidth'] = true;

$this->registerCssFile('@web/css/gift-guide.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/releases.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/largest.css', ['depends' => [\frontend\assets\AppAsset::class]]);

$itemList = ['@type' => 'ItemList', 'name' => $title, 'numberOfItems' => $total, 'itemListOrder' => 'https://schema.org/ItemListOrderAscending', 'itemListElement' => []];
foreach ($sets as $i => $set) {
    $itemList['itemListElement'][] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => trim((string)$set->name), 'url' => LangUrl::to("/lego/{$set->slug}", true)];
}
$aside = '<div class="advent-countdown"><b>' . Html::encode($setPrice($sets[0])) . '</b><span>' . Html::encode(T::tr('per piece, no. 1')) . '</span></div>';
?>

<?= JsonLdRenderer::render([$itemList]) ?>

<?= $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Ranking'),
        'title'           => $title,
        'intro'           => T::tr('Sets you can still buy, from the lowest list price per piece.'),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'releases',
        'showBreadcrumbs' => true,
        'aside'           => $aside,
]) ?>

<div class="container gift-guide releases">
    <?= $this->render('_ranking-tabs', ['active' => 'price-per-piece', 'key' => $key]) ?>
    <nav class="gift-hub-chips largest-nav" aria-label="<?= Html::encode(T::tr('Themes')) ?>">
        <a class="gift-hub-chip" href="<?= Html::encode(Url::to(['/lego/lego/price-per-piece'])) ?>"<?= $key === null ? ' aria-current="page"' : '' ?>><?= Html::encode(T::tr('All themes')) ?></a>
        <?php foreach (BestValueSets::RANKINGS as $k => [$label]): ?>
            <a class="gift-hub-chip" href="<?= Html::encode(Url::to(['/lego/lego/price-per-piece', 'key' => $k])) ?>"<?= $key === $k ? ' aria-current="page"' : '' ?>><?= Html::encode($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="release-intro mb-4">
        <p><?= Html::encode(T::tr('List price divided by the number of pieces, for sets of at least {min} pieces. The average for the {n} sets we compared is {average}.', [
                'min' => BestValueSets::MIN_PIECES, 'n' => $compared, 'average' => $money($average),
            ])) ?>
            <?php if ($key === null): ?><?= Html::encode(T::tr('Sets made of many small pieces come out cheaper, so it is fairest to compare within one theme.')) ?><?php endif; ?></p>
    </div>

    <?= $this->render('_ranking', [
            'sets'      => $sets,
            'showTheme' => $key === null,
            'metric'    => static fn(Set $set): array => [$setPrice($set), T::tr('per piece')],
            'buyable'   => static fn(int $i): bool => true,
            'columns'   => [
                [T::tr('Price per piece'), 'release-num', static fn(Set $set): string => '<b>' . Html::encode($setPrice($set)) . '</b>'],
                [T::tr('Pieces'), 'release-num', static fn(Set $set): string => Html::encode((string)$formatter->asInteger((int)$set->pieces))],
                [T::tr('List price'), 'release-num', static fn(Set $set): string => Html::encode(ReleasePage::price($set) ?? '–')],
                [T::tr('In stores until'), 'largest-year', static fn(Set $set, int $i): string => Html::encode($until($i))],
            ],
            'badge'     => static fn(int $i): string => ReleasePage::state($sets[$i], LargestSets::ON_SALE),
    ]) ?>

    <p class="gift-guide-lead mt-3 mb-0">
        <?= Html::encode(ReleasePage::isEuro()
                ? T::tr('List prices are in euros, from LEGO.com in Germany. Shops set their own prices.')
                : T::tr('List prices are in US dollars, from LEGO.com in the US. Shops set their own prices.')) ?>
        <?= Html::encode(T::tr('Retirement dates are the planned ones.')) ?>
    </p>
    <?php if ($key !== null): ?>
        <p class="mt-2 mb-0"><a href="<?= Html::encode(LangUrl::to('/lego/theme/' . $sets[0]->theme->slug)) ?>"><?= Html::encode(T::tr('All LEGO {theme} sets', ['theme' => $sets[0]->theme->name])) ?></a></p>
    <?php endif; ?>
</div>
