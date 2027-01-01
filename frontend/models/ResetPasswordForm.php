<?php

namespace frontend\models;

use common\components\LoginGuard;
use common\models\User;
use frontend\components\T;
use yii\base\InvalidArgumentException;
use yii\base\Model;

class ResetPasswordForm extends Model
{
    use PasswordRulesTrait;

    public string $password = '';
    public string $password_repeat = '';

    private User $_user;

    public function __construct(string $token, array $config = [])
    {
        if (empty($token)) {
            throw new InvalidArgumentException('Password reset token cannot be blank.');
        }

        $user = User::findByPasswordResetToken($token);
        if (!$user) {
            throw new InvalidArgumentException('Wrong password reset token.');
        }

        $this->_user = $user;

        parent::__construct($config);
    }

    public function rules(): array
    {
        return $this->passwordRules();
    }

    public function attributeLabels(): array
    {
        return [
            'password'        => T::tr('New password'),
            'password_repeat' => T::tr('Repeat new password'),
        ];
    }

    public function resetPassword(): bool
    {
        $user = $this->_user;
        $user->setPassword($this->password);
        $user->removePasswordResetToken();
        $user->generateAuthKey();

        if (!$user->save()) {
            return false;
        }

        LoginGuard::unlock($user);

        return true;
    }
}
