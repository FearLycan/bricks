<?php

namespace frontend\modules\user\models;

use common\models\User;
use frontend\components\T;
use frontend\models\PasswordRulesTrait;
use yii\base\Model;

class ChangePasswordForm extends Model
{
    use PasswordRulesTrait;

    public string $current_password = '';
    public string $password = '';
    public string $password_repeat = '';

    private User $user;

    public function __construct(User $user, array $config = [])
    {
        $this->user = $user;
        parent::__construct($config);
    }

    public function rules(): array
    {
        return array_merge([
            ['current_password', 'required'],
            ['current_password', 'string', 'max' => 255],
            ['current_password', 'validateCurrentPassword'],
        ], $this->passwordRules());
    }

    public function attributeLabels(): array
    {
        return [
            'current_password' => T::tr('Current password'),
            'password'         => T::tr('New password'),
            'password_repeat'  => T::tr('Repeat new password'),
        ];
    }

    public function validateCurrentPassword(string $attribute): void
    {
        if (!$this->hasErrors($attribute) && !$this->user->validatePassword($this->current_password)) {
            $this->addError($attribute, T::tr('Current password is incorrect.'));
        }
    }

    /**
     * A new auth key signs out every other session and "remember me" cookie.
     */
    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $this->user->setPassword($this->password);
        $this->user->removePasswordResetToken();
        $this->user->generateAuthKey();

        return $this->user->save();
    }
}
