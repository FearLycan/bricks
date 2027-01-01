<?php

use frontend\components\T;

/** @var yii\web\View $this */
/** @var common\models\User $user */

$verifyLink = Yii::$app->urlManager->createAbsoluteUrl(['auth/verify-email', 'token' => $user->verification_token]);
$hours = (int)(Yii::$app->params['user.verificationTokenExpire'] / 3600);
?>
<?= T::tr('Hi {name},', ['name' => $user->username]) ?>


<?= T::tr('Thanks for signing up to {app}. Open this link to confirm your email address:', ['app' => Yii::$app->name]) ?>


<?= $verifyLink ?>


<?= T::tr('The link is valid for {hours} hours.', ['hours' => $hours]) ?>

<?= T::tr('If it expires, you can request a new one on the sign-in page.') ?>

<?= T::tr('If you did not create an account, you can ignore this email.') ?>
