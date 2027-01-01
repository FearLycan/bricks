<?php

namespace frontend\models;

use frontend\components\T;
use Yii;

/**
 * One set of password rules for sign-up, password reset and password change.
 * The form needs the fields $password and $password_repeat.
 */
trait PasswordRulesTrait
{
    protected function passwordRules(): array
    {
        return [
            ['password', 'required'],
            ['password', 'string', 'min' => Yii::$app->params['user.passwordMinLength']],
            ['password', 'string', 'max' => 72],
            ['password', 'validatePasswordStrength'],

            ['password_repeat', 'required'],
            ['password_repeat', 'compare', 'compareAttribute' => 'password', 'message' => T::tr('Passwords do not match.')],
        ];
    }

    public function validatePasswordStrength(string $attribute): void
    {
        if ($this->hasErrors($attribute)) {
            return;
        }

        foreach (['/[A-Z]/', '/[a-z]/', '/\d/', '/[^a-zA-Z0-9]/'] as $pattern) {
            if (!preg_match($pattern, $this->$attribute)) {
                $this->addError($attribute, T::tr('Password must contain an uppercase letter, a lowercase letter, a number and a special character.'));

                return;
            }
        }
    }
}
