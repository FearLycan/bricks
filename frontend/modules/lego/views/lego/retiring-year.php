<?php

use common\components\ReleaseCalendar;
use common\components\RetirementCalendar;
use common\models\Set;
use common\schema\JsonLdRenderer;
use frontend\components\AvailabilityBadge;
use frontend\components\Helper;
use frontend\components\LangUrl;
use frontend\components\ReleasePage;
use frontend\components\SeoHelper;
use frontend\components\SetInsights;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * /lego/retiring/2027: every set LEGO retires in a year, a table per theme, with a July / December filter.
 *
 * @var View  $this
 * @var int   $year
 * @var Set[] $sets  biggest first
 * @var int[] $years years that have a page
 */

$past = $year < (int)date('Y');
$setUrl = static fn(Set $s): string => LangUrl::to("/lego/{$s->slug}");
$yearUrl = static fn(int $y): string => Url::to(['/lego/lego/retiring-year', 'year' => $y]);
$yearLabel = static fn(int $y): string => $y < (int)date('Y') ? T::tr('Retired in {year}', ['year' => (string)$y]) : T::tr('Retiring in {year}', ['year' => (string)$y]);
$setCount = static fn(int $n): string => T::tr('{n, plural, =1{# set} other{# sets}}', ['n' => $n]);

/** @var array<string, Set[]> $themes */
$themes = [];
$waves = array_fill_keys(RetirementCalendar::WAVES, 0);
foreach ($sets as $set) {
    $themes[(string)$set->theme->name][] = $set;
    $waves[RetirementCalendar::wave((string)$set->exit_date)]++;
}
uksort($themes, static fn($a, $b) => [count($themes[$b]), (string)$a] <=> [count($themes[$a]), (string)$b]);
/** @var array<string, array{all: int, 07: int, 12: int}> $counts */
$counts = [];
foreach ($themes as $name => &$themeSets) {
    usort($themeSets, static fn(Set $a, Set $b) => [(string)$a->exit_date, -(int)$a->pieces] <=> [(string)$b->exit_date, -(int)$b->pieces]);
    $july = count(array_filter($themeSets, static fn(Set $s): bool => RetirementCalendar::wave((string)$s->exit_date) === '07'));
    $counts[$name] = ['all' => count($themeSets), '07' => $july, '12' => count($themeSets) - $july];
}
unset($themeSets);

$total = count($sets);
$top = array_slice(array_keys($themes), 0, 3);
$count = static fn(callable $test): int => count(array_filter($sets, $test));
$facts = array_filter([
    [$waves['07'], T::tr('by 31 July')],
    [$waves['12'], T::tr('by the end of the year')],
    [$count(static fn(Set $s) => (int)$s->age >= 18), T::tr('for adults (18+)')],
    [$count(static fn(Set $s) => $s->availability === 'LEGO exclusive'), T::tr('sold only by LEGO')],
], static fn(array $fact): bool => $fact[0] > 0);
$highlights = ReleaseCalendar::pickHighlights('', $sets);

$route = ['/lego/lego/retiring-year', 'year' => $year];
$title = $past ? T::tr('LEGO sets retired in {year}', ['year' => (string)$year]) : T::tr('LEGO sets retiring in {year}', ['year' => (string)$year]);
$description = T::tr('{n, plural, =1{# LEGO set} other{# LEGO sets}} with a planned retirement date in {year}, by theme: date, list price and pieces. The most come from {themes}.', [
    'n' => $total, 'year' => (string)$year, 'themes' => implode(', ', $top),
]);

$this->title = $past
    ? T::tr('Retired LEGO sets {year}: list with dates and prices - BrickAtlas', ['year' => (string)$year])
    : T::tr('LEGO sets retiring in {year}: dates and prices - BrickAtlas', ['year' => (string)$year]);
$this->params['metaDescription'] = SeoHelper::truncate($description, 160);
$this->params['canonicalUrl'] = SeoHelper::buildAbsoluteUrl($route);
$this->params['robots'] = 'index,follow';
$this->params['socialTitle'] = $title;
$this->params['socialDescription'] = $this->params['metaDescription'];
$this->params['socialImage'] = $highlights !== [] ? $highlights[0]->getDisplayMainImageUrl() : null;
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
$this->params['breadcrumbs'][] = ['label' => T::tr('Retiring Soon'), 'url' => ['/lego/lego/retiring-soon']];
$this->params['breadcrumbs'][] = (string)$year;
$this->params['fullWidth'] = true;

$this->registerCssFile('@web/css/gift-guide.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/releases.css', ['depends' => [\frontend\assets\AppAsset::class]]);

$position = 0;
$itemList = ['@type' => 'ItemList', 'name' => $title, 'numberOfItems' => $total, 'itemListElement' => []];
foreach ($themes as $themeSets) {
    foreach ($themeSets as $set) {
        $itemList['itemListElement'][] = [
            '@type'    => 'ListItem',
            'position' => ++$position,
            'name'     => trim((string)$set->name),
            'url'      => LangUrl::to("/lego/{$set->slug}", true),
        ];
    }
}

$when = static fn(Set $s): string => Html::tag('span', Html::encode(SetInsights::formatDay((string)$s->exit_date)), [
    'class' => 'retiring-when retiring-when--' . RetirementCalendar::wave((string)$s->exit_date),
]);
$aside = '<div class="advent-countdown"><b>' . $total . '</b><span>'
    . Html::encode(T::tr('{n, plural, =1{set} other{sets}}', ['n' => $total])) . '</span></div>';
$prev = max([0, ...array_filter($years, static fn(int $y): bool => $y < $year)]);
$later = array_filter($years, static fn(int $y): bool => $y > $year);
$next = $later === [] ? 0 : min($later);
?>

<?= JsonLdRenderer::render([$itemList]) ?>

<?= $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Retirements'),
        'title'           => $title,
        'intro'           => $past
                ? T::tr('Sets LEGO planned to retire that year, by theme, with the date and list price.')
                : T::tr('Sets LEGO plans to retire that year, by theme, with the date and list price.'),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'retiring-soon',
        'showBreadcrumbs' => true,
        'aside'           => $aside,
]) ?>

<div class="container gift-guide releases">
    <nav class="release-pager" aria-label="<?= Html::encode(T::tr('Retirements')) ?>">
        <span><?php if ($prev > 0): ?>
            <a href="<?= Html::encode($yearUrl($prev)) ?>"><i class="ph ph-caret-left" aria-hidden="true"></i><?= Html::encode($yearLabel($prev)) ?></a>
        <?php endif; ?></span>
        <a href="<?= Html::encode(Url::to(['/lego/lego/retiring-soon'])) ?>"><?= Html::encode(T::tr('Retiring Soon')) ?></a>
        <span><?php if ($next > 0): ?>
            <a href="<?= Html::encode($yearUrl($next)) ?>"><?= Html::encode($yearLabel($next)) ?><i class="ph ph-caret-right" aria-hidden="true"></i></a>
        <?php endif; ?></span>
    </nav>

    <section class="gift-guide-block">
        <h2 class="gift-guide-h2"><?= Html::encode(T::tr('At a glance')) ?></h2>
        <div class="release-intro">
            <p><?= Html::encode(T::tr('LEGO ends sales mainly on two dates a year: 31 July and 31 December. The longest lists in {year}: {themes}.', [
                    'year' => (string)$year,
                    'themes' => implode(', ', array_map(static fn($t): string => $t . ' (' . $counts[$t]['all'] . ')', $top)),
                ])) ?></p>
            <p class="text-body-secondary"><?= Html::encode($past
                    ? T::tr('The dates are the ones LEGO planned. Some shops keep selling these sets until their stock runs out.')
                    : T::tr('These are planned dates. LEGO sometimes moves them, and popular sets can sell out earlier.')) ?></p>
        </div>
        <div class="release-facts">
            <?php foreach ($facts as [$value, $label]): ?>
                <div class="release-fact"><b><?= (int)$value ?></b><span><?= Html::encode($label) ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="gift-guide-block">
        <h2 class="gift-guide-h2 mb-3"><?= Html::encode(T::tr('Big sets on the list')) ?></h2>
        <div class="release-highlights">
            <?php foreach ($highlights as $set): $price = ReleasePage::price($set); ?>
                <a class="card" href="<?= Html::encode($setUrl($set)) ?>">
                    <span class="set-card-img-wrap">
                        <img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" class="set-card-image" alt="<?= Html::encode(trim((string)$set->name)) ?>">
                        <?= AvailabilityBadge::render($set->availability) ?>
                    </span>
                    <span class="card-body d-flex flex-column">
                        <span class="set-card-number text-muted mb-1"><?= Html::encode($set->theme->name . ' · ' . ReleasePage::number($set)) ?></span>
                        <span class="set-card-title flex-grow-1"><?= Html::encode(trim((string)$set->name)) ?></span>
                        <span class="release-highlight-facts">
                            <?php if ($price !== null): ?><b><?= Html::encode($price) ?></b><?php endif; ?>
                            <span><?= (int)$set->pieces ?> <?= Html::encode(T::tr('pcs')) ?></span>
                        </span>
                        <span class="mt-2"><?= $when($set) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if (min($waves) > 0): ?>
        <div class="retiring-filter" data-retiring-filter hidden>
            <b id="retiring-filter-label"><?= Html::encode(T::tr('Retirement date')) ?></b>
            <span role="group" aria-labelledby="retiring-filter-label">
                <button type="button" data-wave="all" aria-pressed="true"><?= Html::encode(T::tr('All dates')) ?> <small><?= $total ?></small></button>
                <button type="button" data-wave="07" aria-pressed="false"><?= Html::encode(T::tr('July')) ?> <small><?= $waves['07'] ?></small></button>
                <button type="button" data-wave="12" aria-pressed="false"><?= Html::encode(T::tr('December')) ?> <small><?= $waves['12'] ?></small></button>
            </span>
        </div>
    <?php endif; ?>

    <nav class="gift-hub-chips release-jump" aria-label="<?= Html::encode(T::tr('Themes')) ?>">
        <?php $i = 0; foreach ($themes as $name => $themeSets): $c = $counts[$name]; ?>
            <a class="gift-hub-chip" href="#theme-<?= ++$i ?>" data-count-07="<?= $c['07'] ?>" data-count-12="<?= $c['12'] ?>"><?= Html::encode((string)$name) ?> <small data-text-all="<?= $c['all'] ?>" data-text-07="<?= $c['07'] ?>" data-text-12="<?= $c['12'] ?>"><?= $c['all'] ?></small></a>
        <?php endforeach; ?>
    </nav>

    <?php $i = 0; foreach ($themes as $name => $themeSets): $c = $counts[$name]; ?>
        <section class="gift-guide-block release-theme" id="theme-<?= ++$i ?>" data-count-07="<?= $c['07'] ?>" data-count-12="<?= $c['12'] ?>">
            <div class="release-theme-head">
                <h2 class="gift-guide-h2"><?= Html::encode((string)$name) ?></h2>
                <small data-text-all="<?= Html::encode($setCount($c['all'])) ?>" data-text-07="<?= Html::encode($setCount($c['07'])) ?>" data-text-12="<?= Html::encode($setCount($c['12'])) ?>"><?= Html::encode($setCount($c['all'])) ?></small>
                <a href="<?= Html::encode(LangUrl::to('/lego/theme/' . $themeSets[0]->theme->slug)) ?>"><?= Html::encode(T::tr('Whole theme')) ?></a>
            </div>
            <table class="advent-table release-table retiring-table">
                <thead>
                <tr>
                    <th><?= Html::encode(T::tr('Set')) ?></th>
                    <th class="release-num release-wide-only"><?= Html::encode(T::tr('Pieces')) ?></th>
                    <th class="release-num release-wide-only"><?= Html::encode(T::tr('Set year')) ?></th>
                    <th class="release-num"><?= Html::encode(T::tr('List price')) ?></th>
                    <th><?= Html::encode(T::tr('Retirement date')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($themeSets as $set): ?>
                    <tr data-wave="<?= RetirementCalendar::wave((string)$set->exit_date) ?>">
                        <td>
                            <a class="advent-name" href="<?= Html::encode($setUrl($set)) ?>">
                                <span class="advent-thumb"><img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt="" loading="lazy"></span>
                                <span><b><?= Html::encode(trim((string)$set->name)) ?></b> <small><?= Html::encode(ReleasePage::number($set)) ?></small><?php if ($set->availability === 'LEGO exclusive'): ?> <?= ReleasePage::availability($set->availability) ?><?php endif; ?></span>
                            </a>
                        </td>
                        <td class="release-num release-wide-only"><?= (int)$set->pieces ?></td>
                        <td class="release-num release-wide-only"><?= (int)$set->year ?></td>
                        <td class="release-num"><b><?= Html::encode(ReleasePage::price($set) ?? '–') ?></b></td>
                        <td><?= $when($set) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endforeach; ?>

    <p class="gift-guide-lead mb-0"><?= Html::encode(ReleasePage::isEuro()
            ? T::tr('List prices are in euros, from LEGO.com in Germany. Shops set their own prices.')
            : T::tr('List prices are in US dollars, from LEGO.com in the US. Shops set their own prices.')) ?></p>
</div>
<?php
$this->registerJs(<<<'JS'
(function () {
    var filter = document.querySelector('[data-retiring-filter]');
    if (!filter) return;
    filter.hidden = false;
    filter.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-wave]');
        if (!button) return;
        var wave = button.dataset.wave;
        filter.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
        document.querySelectorAll('[data-count-07]').forEach(function (el) {
            el.hidden = wave !== 'all' && el.getAttribute('data-count-' + wave) === '0';
        });
        document.querySelectorAll('tr[data-wave]').forEach(function (row) {
            row.hidden = wave !== 'all' && row.dataset.wave !== wave;
        });
        document.querySelectorAll('[data-text-all]').forEach(function (el) {
            el.textContent = el.getAttribute('data-text-' + wave);
        });
    });
})();
JS);
?>
