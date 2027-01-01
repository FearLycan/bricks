<?php

namespace frontend\models;

use common\models\User;
use common\models\UserActivity;
use frontend\components\AuthMailer;
use frontend\components\T;
use Yii;
use yii\base\Model;

class SignupForm extends Model
{
    use PasswordRulesTrait;

    public string $username = '';
    public string $email = '';
    public string $password = '';
    public string $password_repeat = '';

    /** False when the account exists but the confirmation mail could not be sent. */
    public bool $mailSent = false;

    public function rules(): array
    {
        return array_merge([
            ['username', 'trim'],
            ['username', 'required'],
            ['username', 'string', 'min' => 3, 'max' => 50],
            ['username', 'match', 'pattern' => '/^[a-zA-Z0-9][a-zA-Z0-9_.\-]*[a-zA-Z0-9]$/', 'message' => T::tr('Username must start and end with a letter or number, and may contain letters, numbers, underscores, hyphens and dots.')],
            ['username', 'match', 'pattern' => '/[._\-]{2,}/', 'not' => true, 'message' => T::tr('Username cannot contain consecutive dots, hyphens or underscores.')],
            ['username', 'match', 'pattern' => '/admin/i', 'not' => true, 'message' => T::tr('This username is not allowed.')],
            ['username', 'unique', 'targetClass' => User::class, 'message' => T::tr('This username has already been taken.')],

            ['email', 'trim'],
            ['email', 'required'],
            ['email', 'email'],
            ['email', 'string', 'max' => 100],
            ['email', 'unique', 'targetClass' => User::class, 'message' => T::tr('This email address has already been taken.')],
        ], $this->passwordRules());
    }

    public function attributeLabels(): array
    {
        return [
            'username'        => T::tr('Username'),
            'email'           => T::tr('Email'),
            'password'        => T::tr('Password'),
            'password_repeat' => T::tr('Repeat password'),
        ];
    }

    public function signup(): ?User
    {
        if (!$this->validate()) {
            return null;
        }

        $user = new User();
        $user->username = $this->username;
        $user->email = $this->email;
        $user->setPassword($this->password);
        $user->generateAuthKey();
        $user->generateEmailVerificationToken();
        $user->status = User::STATUS_INACTIVE;

        if (!$user->save()) {
            return null;
        }

        UserActivity::recordSignup((int)$user->id, (string)Yii::$app->language);
        $this->mailSent = AuthMailer::sendVerification($user);

        return $user;
    }
}
