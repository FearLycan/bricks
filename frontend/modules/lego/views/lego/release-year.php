<?php

use common\components\ReleaseCalendar;
use common\models\Set;
use common\schema\JsonLdRenderer;
use frontend\components\AvailabilityBadge;
use frontend\components\Helper;
use frontend\components\LangUrl;
use frontend\components\ReleasePage;
use frontend\components\SeoHelper;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * /lego/releases/2027: themes in rows, months in columns. The sets themselves are on the month pages.
 *
 * @var View                 $this
 * @var int                  $year
 * @var array<string, mixed> $info  see ReleaseCalendar::years()
 * @var array<int, Set>      $sets  highlights and the biggest set of every theme, by id
 * @var int[]                $years years that have a page
 */

$past = $year < (int)date('Y');
$months = $info['months'];
$themes = $info['themes'];
$monthUrl = static fn(string $m): ?string => ReleaseCalendar::has("$year-$m") ? Url::to(['/lego/lego/release-month', 'month' => "$year-$m"]) : null;
$yearUrl = static fn(int $y): string => Url::to(['/lego/lego/release-year', 'year' => $y]);
$monthLabel = static fn(string $m, string $format): string => (string)Yii::$app->formatter->asDate("$year-$m-01", $format);
$setCount = static fn(int $n): string => T::tr('{n, plural, =1{# set} other{# sets}}', ['n' => $n]);
$busiest = $months === [] ? null : (string)array_search(max($months), $months, true);
$busiest = $busiest === null ? null : str_pad($busiest, 2, '0', STR_PAD_LEFT);
$highlights = array_values(array_filter(array_map(static fn(int $id): ?Set => $sets[$id] ?? null, $info['highlights'])));
$monthsWithPage = array_filter(array_map('strval', array_keys($months)), static fn(string $m): bool => ReleaseCalendar::has("$year-" . str_pad($m, 2, '0', STR_PAD_LEFT)));
$wide = count($months) > 4;

$facts = array_filter([
    [count($themes), T::tr('{n, plural, =1{theme} other{themes}}', ['n' => count($themes)])],
    [(int)$info['adults'], T::tr('for adults (18+)')],
    [(int)$info['exclusive'], T::tr('sold only by LEGO')],
    [(int)$info['undated'], T::tr('with no date yet')],
], static fn(array $fact): bool => $fact[0] > 0);

$route = ['/lego/lego/release-year', 'year' => $year];
$title = T::tr('LEGO releases {year}', ['year' => (string)$year]);
$description = SeoHelper::truncate(T::tr('{n, plural, =1{# new LEGO set} other{# new LEGO sets}} for {year}, counted by theme and month. The most come from {themes}.', [
    'n' => (int)$info['count'], 'year' => (string)$year, 'themes' => implode(', ', array_slice(array_keys($themes), 0, 3)),
]), 160);

$this->title = T::tr('LEGO releases {year}: new sets by theme and month - BrickAtlas', ['year' => (string)$year]);
$this->params['metaDescription'] = $description;
$this->params['canonicalUrl'] = SeoHelper::buildAbsoluteUrl($route);
$this->params['robots'] = 'index,follow';
$this->params['socialTitle'] = $title;
$this->params['socialDescription'] = $description;
$this->params['socialImage'] = $highlights !== [] ? $highlights[0]->getDisplayMainImageUrl() : null;
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
$this->params['breadcrumbs'][] = ['label' => T::tr('Releases'), 'url' => ['/lego/lego/releases']];
$this->params['breadcrumbs'][] = (string)$year;
$this->params['fullWidth'] = true;

$this->registerCssFile('@web/css/gift-guide.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/releases.css', ['depends' => [\frontend\assets\AppAsset::class]]);

$itemList = ['@type' => 'ItemList', 'name' => T::tr('Big sets of {year}', ['year' => (string)$year]), 'numberOfItems' => count($highlights), 'itemListElement' => []];
foreach ($highlights as $i => $set) {
    $itemList['itemListElement'][] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => trim((string)$set->name), 'url' => LangUrl::to("/lego/{$set->slug}", true)];
}

$aside = '<div class="advent-countdown"><b>' . (int)$info['count'] . '</b><span>'
    . Html::encode(T::tr('{n, plural, =1{new set} other{new sets}}', ['n' => (int)$info['count']])) . '</span></div>';
$prev = max([0, ...array_filter($years, static fn(int $y): bool => $y < $year)]);
$later = array_filter($years, static fn(int $y): bool => $y > $year);
$next = $later === [] ? 0 : min($later);
?>

<?= JsonLdRenderer::render([$itemList]) ?>

<?= $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Releases'),
        'title'           => $title,
        'intro'           => T::tr('How many new sets each theme gets, month by month, and the biggest ones.'),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'releases',
        'showBreadcrumbs' => true,
        'aside'           => $aside,
]) ?>

<div class="container gift-guide releases">
    <nav class="release-pager" aria-label="<?= Html::encode(T::tr('Releases')) ?>">
        <span><?php if ($prev > 0): ?>
            <a href="<?= Html::encode($yearUrl($prev)) ?>"><i class="ph ph-caret-left" aria-hidden="true"></i><?= Html::encode(T::tr('LEGO releases {year}', ['year' => (string)$prev])) ?></a>
        <?php endif; ?></span>
        <a href="<?= Html::encode(Url::to(['/lego/lego/releases'])) ?>"><?= Html::encode(T::tr('All months')) ?></a>
        <span><?php if ($next > 0): ?>
            <a href="<?= Html::encode($yearUrl($next)) ?>"><?= Html::encode(T::tr('LEGO releases {year}', ['year' => (string)$next])) ?><i class="ph ph-caret-right" aria-hidden="true"></i></a>
        <?php endif; ?></span>
    </nav>

    <section class="gift-guide-block">
        <h2 class="gift-guide-h2"><?= Html::encode(T::tr('At a glance')) ?></h2>
        <div class="release-intro">
            <?php if ($busiest !== null): $args = ['n' => (int)$info['count'], 'year' => (string)$year, 'month' => ReleasePage::monthName("$year-$busiest"), 'k' => max($months)]; ?>
                <p><?= Html::encode($past
                        ? T::tr('{n, plural, =1{# set} other{# sets}} came out in {year}. The busiest month: {month} ({k}).', $args)
                        : T::tr('{n, plural, =1{# set} other{# sets}} known for {year} so far. The busiest month: {month} ({k}).', $args)) ?></p>
            <?php endif; ?>
            <?php if (!$past): ?>
                <p class="text-body-secondary"><?= Html::encode(T::tr('The list grows as LEGO announces more sets.')) ?></p>
            <?php endif; ?>
        </div>
        <div class="release-facts">
            <?php foreach ($facts as [$value, $label]): ?>
                <div class="release-fact"><b><?= $value ?></b><span><?= Html::encode($label) ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($monthsWithPage !== []): ?>
        <section class="gift-guide-block">
            <h2 class="gift-guide-h2 mb-3"><?= Html::encode(T::tr('Months')) ?></h2>
            <div class="release-months">
                <?php foreach ($monthsWithPage as $m): $mm = str_pad($m, 2, '0', STR_PAD_LEFT); ?>
                    <a href="<?= Html::encode((string)$monthUrl($mm)) ?>"><b><?= Html::encode(ReleasePage::monthName("$year-$mm", true)) ?></b><span><?= Html::encode($setCount((int)$months[$m])) ?></span></a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="gift-guide-block">
        <h2 class="gift-guide-h2 mb-3"><?= Html::encode(T::tr('Big sets of {year}', ['year' => (string)$year])) ?></h2>
        <div class="release-highlights">
            <?php foreach ($highlights as $set): $price = ReleasePage::price($set); ?>
                <a class="card" href="<?= Html::encode(LangUrl::to("/lego/{$set->slug}")) ?>">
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
                        <span class="mt-2"><span class="release-when"><?= Html::encode($set->launch_date ? $monthLabel(substr((string)$set->launch_date, 5, 2), 'LLLL') : T::tr('date unknown')) ?></span></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="gift-guide-block">
        <h2 class="gift-guide-h2 mb-3"><?= Html::encode(T::tr('New sets by theme')) ?></h2>
        <div class="release-year-scroll" tabindex="0">
            <table class="advent-table release-year-table<?= $wide ? ' release-year-table--wide' : '' ?>">
                <thead>
                <tr>
                    <th scope="col"><?= Html::encode(T::tr('Series')) ?></th>
                    <?php foreach (array_keys($months) as $m): $mm = str_pad((string)$m, 2, '0', STR_PAD_LEFT); $label = Html::encode($monthLabel($mm, $wide ? 'LLL' : 'LLLL')); $url = $monthUrl($mm); ?>
                        <th scope="col"><?= $url !== null ? Html::a($label, $url) : $label ?></th>
                    <?php endforeach; ?>
                    <?php if ($info['undated'] > 0): ?><th scope="col"><?= Html::encode(T::tr('No date')) ?></th><?php endif; ?>
                    <th scope="col"><?= Html::encode(T::tr('Total')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($themes as $name => $theme): $top = $sets[$theme['top']] ?? null; ?>
                    <tr>
                        <td>
                            <a class="advent-name" href="<?= Html::encode(LangUrl::to('/lego/theme/' . $theme['slug']) . '?year=' . $year) ?>">
                                <span class="advent-thumb"><?php if ($top !== null): ?><img src="<?= Html::encode($top->getDisplayMainImageUrl()) ?>" alt="" loading="lazy"><?php endif; ?></span>
                                <span><b><?= Html::encode((string)$name) ?></b><?php if ($top !== null && !$wide): ?> <small><?= Html::encode(trim((string)$top->name)) ?></small><?php endif; ?></span>
                            </a>
                        </td>
                        <?php foreach (array_keys($months) as $m): ?>
                            <td><?= $theme['months'][$m] ?? '–' ?></td>
                        <?php endforeach; ?>
                        <?php if ($info['undated'] > 0): ?><td><?= $theme['undated'] ?: '–' ?></td><?php endif; ?>
                        <td><b><?= (int)$theme['count'] ?></b></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
