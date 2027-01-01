<?php

use common\models\ContactMessage;
use common\models\OwnedSet;
use common\models\User;
use common\models\Wishlist;
use frontend\components\MenuService;
use frontend\components\SeoHelper;
use frontend\components\T;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * Main menu on phones: a side panel. Desktop uses the navbar in main.php.
 *
 * @var yii\web\View $this
 */

$menu = new MenuService();
$mainItems = $menu->getMainItems();
$shownUrls = array_column($mainItems, 'url');
$user = Yii::$app->user->identity;
$languageName = SeoHelper::LANGUAGE_NAMES[Yii::$app->language] ?? SeoHelper::LANGUAGE_NAMES['en'];
$flag = static fn(string $language): string => Html::img('@web/images/flags/' . $language . '.svg', [
    'class' => 'bricks-flag', 'alt' => '', 'width' => 26, 'height' => 17, 'loading' => 'lazy',
]);
?>

<div class="offcanvas offcanvas-end bricks-menu d-md-none" tabindex="-1" id="bricksMobileMenu" aria-labelledby="bricksMobileMenuTitle">
    <div class="bricks-menu-top">
        <span id="bricksMobileMenuTitle"><?= Html::encode(T::tr('Menu')) ?></span>
        <button type="button" class="bricks-menu-close" data-bs-dismiss="offcanvas" aria-label="<?= Html::encode(T::tr('Close')) ?>">
            <i class="ph ph-x" aria-hidden="true"></i>
        </button>
    </div>
    <nav class="bricks-menu-body" aria-label="<?= Html::encode(T::tr('Main navigation')) ?>">
        <?php foreach ($mainItems as $item): ?>
            <a class="bricks-menu-row<?= $item['highlighted'] ? ' bricks-menu-row--season' : '' ?>" href="<?= Html::encode($item['url']) ?>"><span><?= $item['label'] ?></span></a>
        <?php endforeach; ?>

        <button type="button" class="bricks-menu-row" data-bs-toggle="collapse" data-bs-target="#bricksMenuCategories" aria-expanded="false" aria-controls="bricksMenuCategories">
            <?= Html::encode(T::tr('Categories')) ?>
            <i class="ph ph-caret-down" aria-hidden="true"></i>
        </button>
        <div class="collapse" id="bricksMenuCategories">
            <div class="bricks-menu-links">
                <?php foreach ($menu->getCategoryItems() as $item): ?>
                    <?php if (!in_array($item['url'], $shownUrls, true)): ?>
                        <?= Html::a(Html::encode($item['label']), $item['url']) ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="button" class="bricks-menu-row" data-menu-modal="#wizardModal"><?= Html::encode(T::tr('Find a Set')) ?></button>

        <div class="bricks-menu-foot">
            <div class="bricks-menu-account">
                <?php if ($user instanceof User): ?>
                    <?php $unread = $user->isAdmin() ? ContactMessage::unreadCount() : 0; ?>
                    <div class="bricks-menu-card">
                        <a class="bricks-menu-profile" href="<?= Url::to(['/user/profile']) ?>">
                            <span class="bricks-menu-avatar" aria-hidden="true"><?= Html::encode(mb_strtoupper(mb_substr((string)$user->username, 0, 1))) ?></span>
                            <span class="bricks-menu-profile-text">
                                <strong><?= Html::encode($user->username) ?></strong>
                                <small><?= Html::encode(T::tr('View profile')) ?></small>
                            </span>
                            <i class="ph ph-caret-right" aria-hidden="true"></i>
                        </a>
                        <div class="bricks-menu-counts">
                            <a href="<?= Url::to(['/wishlist/index']) ?>">
                                <strong><i class="ph ph-heart" aria-hidden="true"></i><span data-menu-count="wishlist"><?= count(Wishlist::getCurrentUserSetIds()) ?></span></strong>
                                <?= Html::encode(T::tr('Wishlist')) ?>
                            </a>
                            <a href="<?= Url::to(['/owned-set/index']) ?>">
                                <strong><i class="ph ph-package" aria-hidden="true"></i><span data-menu-count="owned-set"><?= count(OwnedSet::getCurrentUserSetIds()) ?></span></strong>
                                <?= Html::encode(T::tr('Owned sets')) ?>
                            </a>
                        </div>
                        <div class="bricks-menu-actions">
                            <a href="<?= Url::to(['/user/settings']) ?>"><i class="ph ph-gear" aria-hidden="true"></i><?= Html::encode(T::tr('Settings')) ?></a>
                            <?php if ($user->isAdmin()): ?>
                                <a href="<?= Html::encode(Yii::$app->backendUrlManager->createAbsoluteUrl(['/'])) ?>">
                                    <i class="ph ph-speedometer" aria-hidden="true"></i>Admin<?= $unread > 0 ? '<span class="badge text-bg-danger">' . $unread . '</span>' : '' ?>
                                </a>
                            <?php endif; ?>
                            <a href="<?= Url::to(['/auth/logout']) ?>" data-method="post"><i class="ph ph-sign-out" aria-hidden="true"></i><?= Html::encode(T::tr('Logout')) ?></a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="bricks-menu-auth">
                        <?= Html::a(Html::encode(T::tr('Sign in')), ['/auth/login'], ['class' => 'btn btn-outline-secondary']) ?>
                        <?= Html::a(Html::encode(T::tr('Register')), ['/auth/signup'], ['class' => 'btn btn-primary']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php // Rarely needed: one row at the very bottom. ?>
        <button type="button" class="bricks-menu-row bricks-menu-row--language" data-bs-toggle="collapse" data-bs-target="#bricksMenuLanguages" aria-expanded="false" aria-controls="bricksMenuLanguages"
                aria-label="<?= Html::encode(T::tr('Change language')) ?>: <?= Html::encode($languageName) ?>">
            <?= $flag(Yii::$app->language) ?>
            <?= Html::encode($languageName) ?>
            <i class="ph ph-caret-down" aria-hidden="true"></i>
        </button>
        <div class="collapse" id="bricksMenuLanguages">
            <div class="bricks-menu-languages">
                <?php foreach (SeoHelper::SUPPORTED_LANGUAGES as $language): ?>
                    <?php $isActive = $language === Yii::$app->language; ?>
                    <?= Html::a(
                        $flag($language)
                        . Html::encode(SeoHelper::LANGUAGE_NAMES[$language]),
                        SeoHelper::buildCurrentUrlInLanguage($language),
                        ['class' => $isActive ? 'is-active' : null, 'aria-current' => $isActive ? 'true' : null, 'hreflang' => $language, 'lang' => $language]
                    ) ?>
                <?php endforeach; ?>
            </div>
        </div>
    </nav>
</div>
