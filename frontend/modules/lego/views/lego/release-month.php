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
 * /lego/releases/2027-01: a short summary, four highlights and a table per theme.
 *
 * @var View                                  $this
 * @var string                                $month      "2027-01"
 * @var Set[]                                 $sets       biggest first
 * @var array{prev: ?string, next: ?string}   $neighbours
 */

$monthName = ReleasePage::monthName($month);
$setUrl = static fn(Set $s): string => LangUrl::to("/lego/{$s->slug}");
$monthUrl = static fn(string $m): string => Url::to(['/lego/lego/release-month', 'month' => $m]);

/** @var array<string, Set[]> $themes */
$themes = [];
foreach ($sets as $set) {
    $themes[(string)$set->theme->name][] = $set;
}
uksort($themes, static fn($a, $b) => [count($themes[$b]), (string)$a] <=> [count($themes[$a]), (string)$b]);

$total = count($sets);
$biggest = $sets[0];
$topTheme = (string)array_key_first($themes);
$count = static fn(callable $test): int => count(array_filter($sets, $test));
$facts = array_filter([
    [$count(static fn(Set $s) => (int)$s->age >= 18), T::tr('for adults (18+)')],
    [(int)$biggest->pieces, T::tr('pieces in the largest set: {name}', ['name' => trim((string)$biggest->name)])],
    [$count(static fn(Set $s) => $s->availability === 'LEGO exclusive'), T::tr('sold only by LEGO')],
    [$count(static fn(Set $s) => $s->availability === 'Retail - limited'), T::tr('with limited availability')],
], static fn(array $fact): bool => $fact[0] > 0);
$highlights = ReleaseCalendar::pickHighlights($month, $sets);
$intro = ReleasePage::intro($month);

$route = ['/lego/lego/release-month', 'month' => $month];
$title = T::tr('LEGO releases: {month}', ['month' => $monthName]);
$description = T::tr('LEGO releases for {month}: {n, plural, =1{# new set} other{# new sets}} listed by theme, with pieces, age, list price and availability.', ['month' => $monthName, 'n' => $total]);
// Two set names make the snippet specific to the month.
$description = SeoHelper::truncate($description . ' ' . T::tr('Including {sets}.', ['sets' => implode(', ', array_map(static fn(Set $s): string => trim((string)$s->name), array_slice($highlights, 0, 2)))]), 160);

$this->title = T::tr('LEGO releases {month}: new sets and prices - BrickAtlas', ['month' => $monthName]);
$this->params['metaDescription'] = $description;
$this->params['canonicalUrl'] = SeoHelper::buildAbsoluteUrl($route);
$this->params['robots'] = 'index,follow';
$this->params['socialTitle'] = $title;
$this->params['socialDescription'] = $description;
$this->params['socialImage'] = $highlights !== [] ? $highlights[0]->getDisplayMainImageUrl() : null;
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
$this->params['breadcrumbs'][] = ['label' => T::tr('Releases'), 'url' => ['/lego/lego/releases']];
$year = (int)substr($month, 0, 4);
if (ReleaseCalendar::hasYear($year)) {
    $this->params['breadcrumbs'][] = ['label' => (string)$year, 'url' => ['/lego/lego/release-year', 'year' => $year]];
}
$this->params['breadcrumbs'][] = ReleasePage::monthName($month, true);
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

$aside = '<div class="advent-countdown"><b>' . $total . '</b><span>'
    . Html::encode(T::tr('{n, plural, =1{new set} other{new sets}}', ['n' => $total])) . '</span></div>';
?>

<?= JsonLdRenderer::render([$itemList]) ?>

<?= $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Releases'),
        'title'           => $title,
        'intro'           => T::tr('All the new sets in one list, by theme. You can see the pieces, age, list price and where each one is sold.'),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'releases',
        'showBreadcrumbs' => true,
        'aside'           => $aside,
]) ?>

<div class="container gift-guide releases">
    <nav class="release-pager" aria-label="<?= Html::encode(T::tr('All months')) ?>">
        <span><?php if ($neighbours['prev'] !== null): ?>
            <a href="<?= Html::encode($monthUrl($neighbours['prev'])) ?>"><i class="ph ph-caret-left" aria-hidden="true"></i><?= Html::encode(ReleasePage::monthName($neighbours['prev'], true)) ?></a>
        <?php endif; ?></span>
        <a href="<?= Html::encode(Url::to(['/lego/lego/releases'])) ?>"><?= Html::encode(T::tr('All months')) ?></a>
        <span><?php if ($neighbours['next'] !== null): ?>
            <a href="<?= Html::encode($monthUrl($neighbours['next'])) ?>"><?= Html::encode(ReleasePage::monthName($neighbours['next'], true)) ?><i class="ph ph-caret-right" aria-hidden="true"></i></a>
        <?php endif; ?></span>
    </nav>

    <section class="gift-guide-block">
        <h2 class="gift-guide-h2"><?= Html::encode(T::tr('At a glance')) ?></h2>
        <div class="release-intro">
            <?php foreach ($intro as $paragraph): ?>
                <p><?= Html::encode($paragraph) ?></p>
            <?php endforeach; ?>
            <?php if ($intro === []): ?>
                <p><?= Html::encode(T::tr('Themes on the list: {m}. The most new sets: {theme} ({k}).', ['m' => count($themes), 'theme' => $topTheme, 'k' => count($themes[$topTheme])])) ?></p>
            <?php endif; ?>
            <?php if ($month > date('Y-m')): ?>
                <p class="text-body-secondary"><?= Html::encode(T::tr('LEGO is still announcing sets for this month, so the list can change.')) ?></p>
            <?php endif; ?>
        </div>
        <div class="release-facts">
            <?php foreach ($facts as [$value, $label]): ?>
                <div class="release-fact"><b><?= (int)$value ?></b><span><?= Html::encode($label) ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="gift-guide-block">
        <h2 class="gift-guide-h2 mb-3"><?= Html::encode(T::tr('Highlights of the month')) ?></h2>
        <div class="release-highlights">
            <?php foreach ($highlights as $set): ?>
                <a class="card" href="<?= Html::encode($setUrl($set)) ?>">
                    <span class="set-card-img-wrap">
                        <img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" class="set-card-image" alt="<?= Html::encode(trim((string)$set->name)) ?>">
                        <?= AvailabilityBadge::render($set->availability) ?>
                    </span>
                    <span class="card-body d-flex flex-column">
                        <span class="set-card-number text-muted mb-1"><?= Html::encode($set->theme->name . ' · ' . ReleasePage::number($set)) ?></span>
                        <span class="set-card-title flex-grow-1"><?= Html::encode(trim((string)$set->name)) ?></span>
                        <span class="release-highlight-facts">
                            <?php $price = ReleasePage::price($set); ?>
                            <?php if ($price !== null): ?><b><?= Html::encode($price) ?></b><?php endif; ?>
                            <span><?= (int)$set->pieces ?> <?= Html::encode(T::tr('pcs')) ?></span>
                        </span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <nav class="gift-hub-chips release-jump" aria-label="<?= Html::encode(T::tr('Themes')) ?>">
        <?php $i = 0; foreach ($themes as $name => $themeSets): ?>
            <a class="gift-hub-chip" href="#theme-<?= ++$i ?>"><?= Html::encode((string)$name) ?> <small><?= count($themeSets) ?></small></a>
        <?php endforeach; ?>
    </nav>

    <?php $i = 0; foreach ($themes as $name => $themeSets): ?>
        <section class="gift-guide-block release-theme" id="theme-<?= ++$i ?>">
            <div class="release-theme-head">
                <h2 class="gift-guide-h2"><?= Html::encode((string)$name) ?></h2>
                <small><?= Html::encode(T::tr('{n, plural, =1{# set} other{# sets}}', ['n' => count($themeSets)])) ?></small>
                <a href="<?= Html::encode(LangUrl::to('/lego/theme/' . $themeSets[0]->theme->slug)) ?>"><?= Html::encode(T::tr('Whole theme')) ?></a>
            </div>
            <table class="advent-table release-table">
                <thead>
                <tr>
                    <th><?= Html::encode(T::tr('Set')) ?></th>
                    <th class="release-num release-wide-only"><?= Html::encode(T::tr('Pieces')) ?></th>
                    <th class="release-num release-wide-only"><?= Html::encode(T::tr('Age')) ?></th>
                    <th class="release-num"><?= Html::encode(T::tr('List price')) ?></th>
                    <th><?= Html::encode(T::tr('Availability')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($themeSets as $set): ?>
                    <tr>
                        <td>
                            <a class="advent-name" href="<?= Html::encode($setUrl($set)) ?>">
                                <span class="advent-thumb"><img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt="" loading="lazy"></span>
                                <span><b><?= Html::encode(trim((string)$set->name)) ?></b> <small><?= Html::encode(ReleasePage::number($set)) ?></small></span>
                            </a>
                        </td>
                        <td class="release-num release-wide-only"><?= (int)$set->pieces ?></td>
                        <td class="release-num release-wide-only"><?= (int)$set->age > 0 ? (int)$set->age . '+' : '–' ?></td>
                        <td class="release-num"><b><?= Html::encode(ReleasePage::price($set) ?? '–') ?></b></td>
                        <td><?= ReleasePage::availability($set->availability) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endforeach; ?>

    <section class="gift-guide-block">
        <h2 class="gift-guide-h2 mb-3"><?= Html::encode(T::tr('What the availability labels mean')) ?></h2>
        <dl class="release-legend">
            <div><dt><?= ReleasePage::availability('Retail') ?></dt><dd><?= Html::encode(T::tr('sold by LEGO and most toy shops')) ?></dd></div>
            <div><dt><?= ReleasePage::availability('Retail - limited') ?></dt><dd><?= Html::encode(T::tr('sold by LEGO and selected shops')) ?></dd></div>
            <div><dt><?= ReleasePage::availability('LEGO exclusive') ?></dt><dd><?= Html::encode(T::tr('sold in LEGO stores and on LEGO.com')) ?></dd></div>
            <div><dt><?= ReleasePage::availability(AvailabilityBadge::GWP) ?></dt><dd><?= Html::encode(T::tr('added by LEGO to orders above a set amount')) ?></dd></div>
        </dl>
        <p class="gift-guide-lead mb-0"><?= Html::encode(ReleasePage::isEuro()
                ? T::tr('List prices are in euros, from LEGO.com in Germany. Shops set their own prices.')
                : T::tr('List prices are in US dollars, from LEGO.com in the US. Shops set their own prices.')) ?></p>
    </section>
</div>
