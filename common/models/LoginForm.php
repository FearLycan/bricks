<?php

namespace common\models;

use Yii;
use yii\base\Model;

/**
 * Login form (frontend and backend). Call it through common\components\LoginGuard,
 * which limits the attempts.
 */
class LoginForm extends Model
{
    /** Checked when there is no such user, so both answers take the same time. */
    private const DUMMY_HASH = '$2y$13$ehbY1YR68viLhH2/X.z1Q.CFXgkofOibAbZhUhufzdDdDKUGTCZHW';

    /** Username or e-mail address. */
    public $username;
    public $password;
    public $rememberMe = true;

    private ?User $_user = null;
    private bool $_userResolved = false;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            ['username', 'trim'],
            [['username', 'password'], 'required'],
            [['username', 'password'], 'string', 'max' => 255],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'username'   => Yii::t('app', 'Username or email'),
            'password'   => Yii::t('app', 'Password'),
            'rememberMe' => Yii::t('app', 'Remember me'),
        ];
    }

    /**
     * Validates the password.
     */
    public function validatePassword($attribute, $params)
    {
        if ($this->hasErrors()) {
            return;
        }

        $user = $this->findUser();
        $passwordOk = $user
            ? $user->validatePassword($this->password)
            : Yii::$app->security->validatePassword($this->password, self::DUMMY_HASH);

        if (!$user || !$passwordOk) {
            $this->addError($attribute, Yii::t('app', 'Incorrect username, email or password.'));
            return;
        }

        $status = (int)$user->status;

        if ($status === User::STATUS_INACTIVE) {
            $this->addError($attribute, Yii::t('app', 'Please verify your email address before signing in. You can request a new verification link below.'));
            return;
        }

        if ($status !== User::STATUS_ACTIVE) {
            $this->addError($attribute, Yii::t('app', 'Incorrect username, email or password.'));
        }
    }

    /**
     * Logs in a user using the provided username and password.
     *
     * @return bool whether the user is logged in successfully
     */
    public function login()
    {
        if (!$this->validate()) {
            return false;
        }

        $user = $this->findUser();
        if (!$user || (int)$user->status !== User::STATUS_ACTIVE) {
            return false;
        }

        return Yii::$app->user->login($user, $this->rememberMe ? 3600 * 24 * 30 : 0);
    }

    /**
     * Finds user by username or e-mail regardless of status, so we can give better
     * feedback for inactive accounts. The login() method gates by status.
     */
    public function findUser(): ?User
    {
        if (!$this->_userResolved) {
            $login = (string)$this->username;
            $this->_user = $this->findBy('username', $login);
            if ($this->_user === null && str_contains($login, '@')) {
                $this->_user = $this->findBy('email', $login);
            }
            $this->_userResolved = true;
        }

        return $this->_user;
    }

    private function findBy(string $attribute, string $value): ?User
    {
        return User::find()
            ->where([$attribute => $value])
            ->andWhere(['!=', 'status', User::STATUS_DELETED])
            ->one();
    }
}
