<?php

use frontend\components\T;

/** @var yii\web\View $this */
/** @var common\models\User $user */

$resetLink = Yii::$app->urlManager->createAbsoluteUrl(['auth/reset-password', 'token' => $user->password_reset_token]);
$minutes = (int)(Yii::$app->params['user.passwordResetTokenExpire'] / 60);
?>
<?= T::tr('Hi {name},', ['name' => $user->username]) ?>


<?= T::tr('We received a request to reset your {app} password. Open this link to choose a new one:', ['app' => Yii::$app->name]) ?>


<?= $resetLink ?>


<?= T::tr('The link is valid for {minutes} minutes.', ['minutes' => $minutes]) ?>

<?= T::tr('If you did not ask for this, ignore this email. Your password will not change.') ?>
