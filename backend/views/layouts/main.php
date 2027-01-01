<?php

/** @var \yii\web\View $this */

/** @var string $content */

use backend\assets\AppAsset;
use backend\components\AdminNavigation;
use common\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
    <!DOCTYPE html>
    <html lang="<?= Yii::$app->language ?>" class="h-100">
    <head>
        <meta charset="<?= Yii::$app->charset ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <?php $this->registerCsrfMetaTags() ?>
        <title><?= Html::encode($this->title) ?></title>
        <?php $this->head() ?>
    </head>
    <body class="backend-layout d-flex flex-column h-100">
    <?php $this->beginBody() ?>

    <main role="main" class="backend-main flex-grow-1">
        <div class="container-fluid">
            <div class="row min-vh-100">
                <div class="sidebar d-flex flex-column flex-shrink-0 p-3 text-bg-dark col-md-3 col-lg-2">
                    <a href="/" class="sidebar-brand d-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
                        <?= Html::img('@web/images/logo-transparent.png', [
                                'alt'     => Yii::$app->name,
                                'loading' => 'lazy',
                                'style'   => 'height: 32px; width: 32px;',
                                'class'   => 'd-inline-block align-text-top me-2',
                        ]) ?>
                        <span class="fs-5">BrickAtlas Admin</span>
                    </a>
                    <hr>

                    <?php
                    try {
                        $unreadMessages = Yii::$app->user->isGuest ? 0 : \common\models\ContactMessage::unreadCount();
                    } catch (\Throwable) {
                        $unreadMessages = 0;
                    }
                    ?>
                    <?= Nav::widget([
                            'options'      => ['class' => 'nav nav-pills flex-column mb-auto'],
                            'encodeLabels' => false,
                            'items'        => AdminNavigation::items((string)Yii::$app->controller->id, $unreadMessages),
                    ]) ?>

                    <hr>
                    <div class="d-flex align-items-center gap-2 text-white">
                        <i class="bi bi-person-circle"></i>
                        <strong class="text-truncate"><?= Html::encode(Yii::$app->user->identity->username) ?></strong>
                        <?= Html::a('Sign out', ['/site/logout'], ['class' => 'sidebar-signout ms-auto text-nowrap', 'data-method' => 'post']) ?>
                    </div>
                </div>

                <div class="backend-panel col-md-9 ms-sm-auto col-lg-10 px-md-3 pt-2 pb-2">
                    <header class="d-none">
                        <?php
                        NavBar::begin([
                                'brandLabel' => Yii::$app->name,
                                'brandUrl'   => Yii::$app->homeUrl,
                                'options'    => [
                                        'class' => 'navbar navbar-expand-md navbar-dark bg-dark',
                                ],
                        ]);
                        $menuItems = [
                                ['label' => 'Home', 'url' => ['/site/index']],
                        ];
                        if (Yii::$app->user->isGuest) {
                            $menuItems[] = ['label' => 'Login', 'url' => ['/site/login']];
                        }
                        echo Nav::widget([
                                'options' => ['class' => 'navbar-nav me-auto mb-2 mb-md-0'],
                                'items'   => $menuItems,
                        ]);
                        if (Yii::$app->user->isGuest) {
                            echo Html::tag('div', Html::a('Login', ['/site/login'], ['class' => ['btn btn-link login text-decoration-none']]), ['class' => ['d-flex']]);
                        } else {
                            echo Html::beginForm(['/site/logout'], 'post', ['class' => 'd-flex'])
                                    . Html::submitButton(
                                            'Logout (' . Yii::$app->user->identity->username . ')',
                                            ['class' => 'btn btn-link logout text-decoration-none']
                                    )
                                    . Html::endForm();
                        }
                        NavBar::end();
                        ?>
                    </header>
                    <div class="backend-content">
                        <?= Breadcrumbs::widget([
                                'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
                        ]) ?>
                        <?= Alert::widget() ?>
                        <?= $content ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('change', function (e) {
            const checkbox = e.target;
            if (!checkbox.matches('.form-check-input[role="switch"]')) {
                return;
            }

            const form = checkbox.closest('form');
            if (!form) {
                return;
            }

            const formData = new FormData(form);
            checkbox.disabled = true;

            fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {'X-Requested-With': 'XMLHttpRequest'},
            })
            .then(function (response) {
                if (!response.ok) throw new Error();
                return response.json();
            })
            .then(function (data) {
                if (!data.success) throw new Error();
            })
            .catch(function () {
                checkbox.checked = !checkbox.checked;
            })
            .finally(function () {
                checkbox.disabled = false;
            });
        });
    </script>
    <?php $this->endBody() ?>
    </body>
    </html>
<?php $this->endPage();
