<?php

use frontend\components\T;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\User $user */

$resetLink = Yii::$app->urlManager->createAbsoluteUrl(['auth/reset-password', 'token' => $user->password_reset_token]);
$minutes = (int)(Yii::$app->params['user.passwordResetTokenExpire'] / 60);
$this->title = T::tr('Reset your password');
?>

<h2 style="margin:0 0 10px;font-size:24px;font-weight:700;color:#111827;letter-spacing:-.3px;">
    <?= Html::encode($this->title) ?>
</h2>
<p style="margin:0 0 28px;font-size:15px;color:#6b7280;line-height:1.65;">
    <?= Html::encode(T::tr('Hi {name},', ['name' => $user->username])) ?><br>
    <?= Html::encode(T::tr('We received a request to reset your password. Click the button below to choose a new one.')) ?>
</p>

<!-- CTA button -->
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:32px;">
    <tr>
        <td style="border-radius:12px;background:#1a1a2e;">
            <a href="<?= Html::encode($resetLink) ?>"
               style="display:inline-block;padding:15px 36px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:12px;letter-spacing:.1px;">
                <?= Html::encode(T::tr('Choose new password')) ?>
            </a>
        </td>
    </tr>
</table>

<!-- Info note -->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;">
    <tr>
        <td style="background:#f8fafc;border-radius:10px;padding:14px 18px;border-left:3px solid #FFD700;">
            <p style="margin:0;font-size:13px;color:#6b7280;line-height:1.5;">
                <?= Html::encode(T::tr('The link is valid for {minutes} minutes.', ['minutes' => $minutes])) ?>
                <?= Html::encode(T::tr('If you did not ask for this, ignore this email. Your password will not change.')) ?>
            </p>
        </td>
    </tr>
</table>

<!-- Fallback URL -->
<p style="margin:0 0 5px;font-size:12px;color:#9ca3af;line-height:1.5;">
    <?= Html::encode(T::tr('Button not working? Copy this address into your browser:')) ?>
</p>
<p style="margin:0;font-size:12px;word-break:break-all;">
    <a href="<?= Html::encode($resetLink) ?>" style="color:#1a1a2e;text-decoration:underline;"><?= Html::encode($resetLink) ?></a>
</p>
