<?php

namespace frontend\components;

use common\models\User;
use Throwable;
use Yii;

/**
 * Account e-mails (confirmation, password reset). A mail server failure is
 * logged and reported as false, so the page can tell the user what happened.
 */
class AuthMailer
{
    public static function sendVerification(User $user): bool
    {
        return self::send($user, 'emailVerify', T::tr('Confirm your {app} account', ['app' => Yii::$app->name]));
    }

    public static function sendPasswordReset(User $user): bool
    {
        return self::send($user, 'passwordResetToken', T::tr('Reset your {app} password', ['app' => Yii::$app->name]));
    }

    private static function send(User $user, string $template, string $subject): bool
    {
        try {
            $sent = Yii::$app->mailer
                ->compose(['html' => $template . '-html', 'text' => $template . '-text'], ['user' => $user])
                ->setFrom([Yii::$app->params['senderEmail'] => Yii::$app->params['senderName']])
                ->setTo($user->email)
                ->setSubject($subject)
                ->send();
        } catch (Throwable $e) {
            Yii::error('Account mail "' . $template . '" not sent to user #' . $user->id . ': ' . $e->getMessage(), __METHOD__);

            return false;
        }

        if (!$sent) {
            Yii::error('Account mail "' . $template . '" refused by the mailer, user #' . $user->id, __METHOD__);
        }

        return $sent;
    }
}
