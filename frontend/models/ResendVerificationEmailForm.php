<?php

namespace frontend\models;

use common\models\User;
use frontend\components\AuthMailer;
use frontend\components\T;
use yii\base\Model;

class ResendVerificationEmailForm extends Model
{
    public string $email = '';

    public function rules(): array
    {
        return [
            ['email', 'trim'],
            ['email', 'required'],
            ['email', 'email'],
        ];
    }

    public function attributeLabels(): array
    {
        return ['email' => T::tr('Email')];
    }

    /**
     * Always a fresh token: the old one may be expired or about to expire.
     * An unknown address is not an error, the page must not tell who has an account.
     *
     * @return bool false only when the mail could not be sent
     */
    public function sendEmail(): bool
    {
        $user = User::findOne(['status' => User::STATUS_INACTIVE, 'email' => $this->email]);
        if (!$user) {
            return true;
        }

        $user->generateEmailVerificationToken();

        return $user->save() && AuthMailer::sendVerification($user);
    }
}
