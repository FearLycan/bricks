<?php

use common\models\User;
use common\models\UserSettings;
use frontend\components\T;
use frontend\modules\user\models\ChangePasswordForm;
use frontend\modules\user\models\SettingsForm;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\web\View;
use yii\widgets\ActiveForm;

/**
 * @var View         $this
 * @var User         $user
 * @var SettingsForm $model
 * @var ChangePasswordForm $passwordForm
 */

$languageNames = [
    'en' => 'English',
    'pl' => 'Polski',
    'de' => 'Deutsch',
    'fr' => 'Français',
    'es' => 'Español',
    'it' => 'Italiano',
    'ja' => '日本語',
];
$languageOptions = [];
foreach (UserSettings::SUPPORTED_LANGUAGES as $code) {
    $languageOptions[$code] = ($languageNames[$code] ?? $code) . ' (' . $code . ')';
}

$this->title = T::tr('Settings') . ' · ' . $user->username;
$this->params['metaDescription'] = T::tr('Manage your BrickAtlas preferences.');
$this->params['robots'] = 'noindex,nofollow';
$this->params['breadcrumbs'][] = ['label' => T::tr('Profile'), 'url' => ['/user/profile']];
$this->params['breadcrumbs'][] = T::tr('Settings');

?>

<div class="col-12 mt-4">
    <h1 class="page-title mb-1">
        
        <?= Html::encode(T::tr('Settings')) ?>
    </h1>
    <p class="text-muted mb-4"><?= Html::encode(T::tr('Tweak how the catalog behaves for your account.')) ?></p>

    <div class="row g-3">
        <div class="col-lg-8">
            <?php $form = ActiveForm::begin([
                'id'                     => 'user-settings-form',
                'enableClientValidation' => false,
                'fieldConfig'            => ['template' => "{input}"],
            ]); ?>

            <section class="user-page-card">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <h3 class="user-page-card-title">
                        <?= Html::encode(T::tr('Catalog display')) ?>
                    </h3>
                    <span class="user-page-eyebrow"><?= Html::encode(T::tr('Preferences')) ?></span>
                </div>
                <div class="user-page-card-divider"></div>

                <div class="user-page-setting-row">
                    <div class="user-page-setting-text">
                        <p class="user-page-setting-label">
                            <?= Html::encode(T::tr('Hide sets I already own')) ?>
                        </p>
                        <p class="user-page-setting-hint">
                            <?= Html::encode(T::tr('When enabled, sets you mark as owned are hidden from the main catalog, search and new arrivals.')) ?>
                        </p>
                    </div>
                    <div class="user-page-setting-switch form-check form-switch">
                        <?= Html::activeCheckbox($model, 'hide_owned_sets', [
                            'label'   => false,
                            'value'   => 1,
                            'uncheck' => '0',
                            'class'   => 'form-check-input',
                            'id'      => 'settings-hide-owned',
                            'role'    => 'switch',
                        ]) ?>
                    </div>
                </div>
            </section>

            <section class="user-page-card mt-3 d-none">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <h3 class="user-page-card-title">
                        <?= Html::encode(T::tr('Language')) ?>
                    </h3>
                    <span class="user-page-eyebrow"><?= Html::encode(T::tr('Preferences')) ?></span>
                </div>
                <div class="user-page-card-divider"></div>

                <div class="user-page-setting-row">
                    <div class="user-page-setting-text">
                        <p class="user-page-setting-label">
                            <?= Html::encode(T::tr('Preferred language')) ?>
                        </p>
                        <p class="user-page-setting-hint">
                            <?= Html::encode(T::tr('Pick a language for the interface. We remember your choice across sessions and devices.')) ?>
                        </p>
                    </div>
                    <div class="user-page-setting-switch">
                        <?= Html::activeDropDownList($model, 'preferred_language', $languageOptions, [
                            'class' => 'form-select',
                            'id'    => 'settings-preferred-language',
                        ]) ?>
                    </div>
                </div>
            </section>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <?= Html::encode(T::tr('Save settings')) ?>
                </button>
                <?= Html::a(T::tr('Cancel'), ['/user/profile'], ['class' => 'btn btn-outline-secondary']) ?>
            </div>

            <?php ActiveForm::end(); ?>

            <?php $form = ActiveForm::begin([
                'id'                     => 'change-password-form',
                'action'                 => ['/user/settings/password'],
                'enableClientValidation' => false,
                'fieldConfig'            => [
                    'options'      => ['class' => 'mb-3'],
                    'labelOptions' => ['class' => 'form-label'],
                    'errorOptions' => ['class' => 'invalid-feedback d-block'],
                ],
            ]); ?>
            <section class="user-page-card mt-4">
                <h3 class="user-page-card-title">
                    <?= Html::encode(T::tr('Change password')) ?>
                </h3>
                <div class="user-page-card-divider"></div>

                <?= $form->field($passwordForm, 'current_password')->passwordInput(['autocomplete' => 'current-password']) ?>
                <?= $form->field($passwordForm, 'password')
                    ->passwordInput(['autocomplete' => 'new-password'])
                    ->hint(Html::encode(T::tr('{n}+ characters', ['n' => (int)Yii::$app->params['user.passwordMinLength']]) . ' · ' . T::tr('Uppercase letter') . ' · ' . T::tr('Lowercase letter') . ' · ' . T::tr('Number') . ' · ' . T::tr('Special character')), ['class' => 'form-text']) ?>
                <?= $form->field($passwordForm, 'password_repeat')->passwordInput(['autocomplete' => 'new-password']) ?>

                <p class="user-page-setting-hint mb-3">
                    <?= Html::encode(T::tr('After the change you stay signed in here. Other devices will have to sign in again.')) ?>
                </p>
                <button type="submit" class="btn btn-primary">
                    <?= Html::encode(T::tr('Change password')) ?>
                </button>
            </section>
            <?php ActiveForm::end(); ?>
        </div>

        <div class="col-lg-4">
            <section class="user-page-card">
                <h3 class="user-page-card-title mb-2">
                    <?= Html::encode(T::tr('Tips')) ?>
                </h3>
                <p class="text-muted small mb-2">
                    <?= Html::encode(T::tr('Tap the box icon on any set to mark it as owned.')) ?>
                </p>
                <p class="text-muted small mb-0">
                    <?= Html::encode(T::tr('Your settings are private and save instantly.')) ?>
                </p>
            </section>
        </div>
    </div>
</div>
