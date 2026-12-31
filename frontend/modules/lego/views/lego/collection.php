<?php

use common\components\LargestSets;
use common\components\SetCollections;
use common\models\OwnedSet;
use common\models\Set;
use common\schema\JsonLdRenderer;
use frontend\components\CollectionPage;
use frontend\components\Helper;
use frontend\components\LangUrl;
use frontend\components\ReleasePage;
use frontend\components\SeoHelper;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;

/**
 * /lego/collections/winter-village: the whole collection in order, with "I have it" buttons and progress.
 *
 * @var View   $this
 * @var string $key
 * @var Set[]  $sets oldest first
 */

$name = CollectionPage::name($key);
$total = count($sets);
$first = $sets[0];
$last = $sets[$total - 1];
$firstYear = (string)(int)$first->year;
$number = static fn(int $n): string => (string)Yii::$app->formatter->asInteger($n);
$setUrl = static fn(Set $s): string => LangUrl::to("/lego/{$s->slug}");
$states = array_map(static fn(Set $s): string => LargestSets::state($s->launch_date, $s->exit_date, (int)$s->year), $sets);
$onSale = count(array_keys($states, LargestSets::ON_SALE, true));
$isGuest = Yii::$app->user->isGuest;
$owned = count(array_filter($sets, static fn(Set $s): bool => OwnedSet::isOwnedByCurrentUser((int)$s->id)));

$route = ['/lego/lego/collection', 'key' => $key];
$title = T::tr('LEGO {name}: all sets', ['name' => $name]);
$description = SeoHelper::truncate(T::tr('All {n} sets of the LEGO {name} collection in order, from {first} ({year}) to {last}. See which ones you can still buy and mark the ones you have.', [
    'n' => $total, 'name' => $name, 'first' => trim((string)$first->name), 'year' => $firstYear, 'last' => trim((string)$last->name),
]), 160);

$this->title = T::tr('LEGO {name}: all {n} sets since {year} - BrickAtlas', ['name' => $name, 'n' => $total, 'year' => $firstYear]);
$this->params['metaDescription'] = $description;
$this->params['canonicalUrl'] = SeoHelper::buildAbsoluteUrl($route);
$this->params['robots'] = 'index,follow';
$this->params['socialTitle'] = $title;
$this->params['socialDescription'] = $description;
$this->params['socialImage'] = $last->getDisplayMainImageUrl();
$this->params['breadcrumbs'][] = ['label' => Helper::getLegoName(), 'url' => ['/lego']];
$this->params['breadcrumbs'][] = ['label' => T::tr('Collections'), 'url' => ['/lego/lego/collections']];
$this->params['breadcrumbs'][] = $name;
$this->params['fullWidth'] = true;

$this->registerCssFile('@web/css/gift-guide.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/releases.css', ['depends' => [\frontend\assets\AppAsset::class]]);
$this->registerCssFile('@web/css/largest.css', ['depends' => [\frontend\assets\AppAsset::class]]);

$itemList = ['@type' => 'ItemList', 'name' => $title, 'numberOfItems' => $total, 'itemListElement' => []];
foreach ($sets as $i => $set) {
    $itemList['itemListElement'][] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => trim((string)$set->name), 'url' => LangUrl::to("/lego/{$set->slug}", true)];
}
$facts = array_filter([
    [$firstYear, T::tr('year of the first set')],
    [$number(array_sum(array_map(static fn(Set $s): int => (int)$s->pieces, $sets))), T::tr('pieces altogether')],
    [(string)$onSale, T::tr('still in stores')],
], static fn(array $fact): bool => $fact[0] !== '0');
$aside = '<div class="advent-countdown"><b>' . $total . '</b><span>'
    . Html::encode(T::tr('{n, plural, =1{set} other{sets}}', ['n' => $total])) . '</span></div>';
?>

<?= JsonLdRenderer::render([$itemList]) ?>

<?= $this->render('@frontend/views/_partials/_page-hero', [
        'eyebrow'         => T::tr('Collections'),
        'title'           => $title,
        'intro'           => T::tr('The whole collection year by year, with the sets you can still buy.'),
        'image'           => null,
        'icon'            => null,
        'modifier'        => 'releases',
        'showBreadcrumbs' => true,
        'aside'           => $aside,
]) ?>

<div class="container gift-guide releases">
    <nav class="gift-hub-chips largest-nav" aria-label="<?= Html::encode(T::tr('Collections')) ?>">
        <?php foreach (array_keys(SetCollections::COLLECTIONS) as $k): ?>
            <a class="gift-hub-chip" href="<?= Html::encode(Url::to(['/lego/lego/collection', 'key' => $k])) ?>"<?= $k === $key ? ' aria-current="page"' : '' ?>><?= Html::encode(CollectionPage::name($k)) ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="gift-guide-block">
        <div class="release-intro"><p><?= Html::encode(CollectionPage::intro($key)) ?></p></div>
        <div class="release-facts">
            <?php foreach ($facts as [$value, $label]): ?>
                <div class="release-fact"><b><?= Html::encode($value) ?></b><span><?= Html::encode($label) ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($isGuest): ?>
        <div class="collection-progress">
            <div>
                <b><?= Html::encode(T::tr('Collecting this one?')) ?></b>
                <span><?= Html::encode(T::tr('With an account you can mark the sets you have and see which ones are missing.')) ?></span>
            </div>
            <span class="collection-progress-links">
                <?= Html::a(Html::encode(T::tr('Create an account')), ['/auth/signup'], ['class' => 'btn btn-primary btn-sm', 'rel' => 'nofollow']) ?>
                <?= Html::a(Html::encode(T::tr('Sign in')), ['/auth/login'], ['class' => 'btn btn-outline-secondary btn-sm', 'rel' => 'nofollow']) ?>
            </span>
        </div>
    <?php else: ?>
        <div class="collection-progress" data-collection-progress data-total="<?= $total ?>">
            <div aria-live="polite">
                <b data-template="<?= Html::encode(T::tr('You have {k} of {n}', ['k' => '#', 'n' => $total])) ?>"><?= Html::encode(T::tr('You have {k} of {n}', ['k' => $owned, 'n' => $total])) ?></b>
                <span data-template="<?= Html::encode(T::tr('Missing: {k}.', ['k' => '#'])) ?>" data-done="<?= Html::encode(T::tr('You have them all!')) ?>"><?= Html::encode($owned === $total ? T::tr('You have them all!') : T::tr('Missing: {k}.', ['k' => $total - $owned])) ?></span>
            </div>
            <span class="collection-bar"><i style="width: <?= round($owned / $total * 100) ?>%"></i></span>
        </div>
    <?php endif; ?>

    <div class="collection-grid">
        <?php foreach ($sets as $i => $set):
            $price = ReleasePage::price($set);
            $isOwned = OwnedSet::isOwnedByCurrentUser((int)$set->id);
            $setFacts = array_filter([
                $number((int)$set->pieces) . ' ' . T::tr('pcs'),
                (int)$set->minifigures > 0 ? T::tr('{n, plural, =1{# minifigure} other{# minifigures}}', ['n' => (int)$set->minifigures]) : null,
                $price,
            ]); ?>
            <div class="collection-card">
                <span class="collection-year"><?= (int)$set->year ?></span>
                <a href="<?= Html::encode($setUrl($set)) ?>" tabindex="-1" aria-hidden="true"><img src="<?= Html::encode($set->getDisplayMainImageUrl()) ?>" alt=""<?= $i > 5 ? ' loading="lazy"' : '' ?>></a>
                <div class="collection-body">
                    <small><?= Html::encode(ReleasePage::number($set)) ?></small>
                    <a class="collection-name" href="<?= Html::encode($setUrl($set)) ?>"><?= Html::encode(trim((string)$set->name)) ?></a>
                    <span class="collection-facts"><?= Html::encode(implode(' · ', $setFacts)) ?></span>
                    <div class="collection-row">
                        <span><?= ReleasePage::state($set, $states[$i], T::tr('Retired')) ?></span>
                        <?php if (!$isGuest && $set->isReleased()): ?>
                            <button type="button" class="js-owned-set-toggle collection-own<?= $isOwned ? ' is-active' : '' ?>"
                                    data-set-id="<?= (int)$set->id ?>"
                                    data-toggle-url="<?= Html::encode(Url::to(['/owned-set/toggle'])) ?>"
                                    data-label-add="<?= Html::encode(T::tr('Add to owned sets')) ?>"
                                    data-label-remove="<?= Html::encode(T::tr('Remove from owned sets')) ?>"
                                    aria-pressed="<?= $isOwned ? 'true' : 'false' ?>">
                                <span class="collection-own-off"><?= Html::encode(T::tr('Add to mine')) ?></span>
                                <span class="collection-own-on"><?= Html::encode(T::tr('I have it')) ?></span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="gift-guide-lead mt-3 mb-0">
        <?= Html::encode(ReleasePage::isEuro()
                ? T::tr('List prices are in euros, from LEGO.com in Germany. Shops set their own prices.')
                : T::tr('List prices are in US dollars, from LEGO.com in the US. Shops set their own prices.')) ?>
        <?= Html::encode(T::tr('Retirement dates are the planned ones.')) ?>
    </p>
</div>
<?php
if (!$isGuest) {
    // owned-set.js saves the click and flips .is-active; only the summary is updated here.
    $this->registerJs(<<<'JS'
(function () {
    var box = document.querySelector('[data-collection-progress]');
    if (!box) return;
    var buttons = document.querySelectorAll('.collection-own');
    var total = Number(box.dataset.total);
    var head = box.querySelector('b');
    var rest = box.querySelector('[data-done]');
    var update = function () {
        var owned = document.querySelectorAll('.collection-own.is-active').length;
        head.textContent = head.dataset.template.replace('#', owned);
        rest.textContent = owned >= total ? rest.dataset.done : rest.dataset.template.replace('#', total - owned);
        box.querySelector('i').style.width = (owned / total * 100) + '%';
    };
    var observer = new MutationObserver(update);
    buttons.forEach(function (button) { observer.observe(button, {attributes: true, attributeFilter: ['aria-pressed']}); });
})();
JS);
}
?>
