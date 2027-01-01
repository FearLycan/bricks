<?php

namespace common\models;

use common\enums\UserStatusEnum;
use common\enums\UserRoleEnum;
use Yii;
use yii\base\NotSupportedException;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\db\BaseActiveRecord;
use yii\db\Expression;
use yii\web\IdentityInterface;

/**
 * User model
 *
 * @property integer $id
 * @property string  $username
 * @property string  $password_hash
 * @property string  $password_reset_token
 * @property string  $verification_token
 * @property string  $email
 * @property string  $role
 * @property string  $auth_key
 * @property integer $status
 * @property string  $created_at
 * @property string  $updated_at
 * @property string  $password write-only password
 *
 * @property UserSettings|null $settings
 * @property UserActivity|null $activity
 */
class User extends ActiveRecord implements IdentityInterface
{
    const STATUS_DELETED  = UserStatusEnum::DELETED->value;
    const STATUS_INACTIVE = UserStatusEnum::INACTIVE->value;
    const STATUS_ACTIVE   = UserStatusEnum::ACTIVE->value;


    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%user}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'timestamp' => [
                'class' => TimestampBehavior::class,
                'attributes' => [
                    BaseActiveRecord::EVENT_BEFORE_INSERT => ['created_at', 'updated_at'],
                    BaseActiveRecord::EVENT_BEFORE_UPDATE => ['updated_at'],
                ],
                'value' => new Expression('NOW()'),
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            ['role', 'default', 'value' => UserRoleEnum::USER->value],
            ['role', 'in', 'range' => array_column(UserRoleEnum::cases(), 'value')],
            ['status', 'default', 'value' => self::STATUS_INACTIVE],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_DELETED]],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentity($id)
    {
        return static::findOne(['id' => $id, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * {@inheritdoc}
     */
    public static function findIdentityByAccessToken($token, $type = null)
    {
        throw new NotSupportedException('"findIdentityByAccessToken" is not implemented.');
    }

    /**
     * Finds user by username
     *
     * @param string $username
     * @return static|null
     */
    public static function findByUsername($username)
    {
        return static::findOne(['username' => $username, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Finds user by password reset token
     *
     * @param string $token password reset token
     * @return static|null
     */
    public static function findByPasswordResetToken($token)
    {
        if (!static::isPasswordResetTokenValid($token)) {
            return null;
        }

        return static::findOne([
            'password_reset_token' => $token,
            'status'               => self::STATUS_ACTIVE,
        ]);
    }

    /**
     * Finds user by verification email token
     *
     * @param string $token verify email token
     * @return static|null
     */
    public static function findByVerificationToken($token)
    {
        if (!static::isVerificationTokenValid($token)) {
            return null;
        }

        return static::findOne([
            'verification_token' => $token,
            'status'             => self::STATUS_INACTIVE,
        ]);
    }

    /**
     * Finds out if password reset token is valid
     *
     * @param string $token password reset token
     * @return bool
     */
    public static function isPasswordResetTokenValid($token)
    {
        return static::isTokenValid($token, (int)Yii::$app->params['user.passwordResetTokenExpire']);
    }

    /**
     * Finds out if email verification token is valid
     */
    public static function isVerificationTokenValid($token): bool
    {
        return static::isTokenValid($token, (int)Yii::$app->params['user.verificationTokenExpire']);
    }

    private static function isTokenValid($token, int $expire): bool
    {
        if (empty($token) || !is_string($token)) {
            return false;
        }

        $pos = strrpos($token, '_');
        if ($pos === false) {
            return false;
        }

        $timestamp = (int)substr($token, $pos + 1);
        return $timestamp > 0 && $timestamp + $expire >= time();
    }

    /**
     * {@inheritdoc}
     */
    public function getId()
    {
        return $this->getPrimaryKey();
    }

    /**
     * {@inheritdoc}
     */
    public function getAuthKey()
    {
        return $this->auth_key;
    }

    /**
     * {@inheritdoc}
     */
    public function validateAuthKey($authKey)
    {
        if (!is_string($authKey)) {
            return false;
        }

        return hash_equals((string)$this->getAuthKey(), $authKey);
    }

    /**
     * Removes email verification token
     */
    public function removeVerificationToken(): void
    {
        $this->verification_token = null;
    }

    /**
     * Validates password
     *
     * @param string $password password to validate
     * @return bool if password provided is valid for current user
     */
    public function validatePassword($password)
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    /**
     * Generates password hash from password and sets it to the model
     *
     * @param string $password
     */
    public function setPassword($password)
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    /**
     * Generates "remember me" authentication key
     */
    public function generateAuthKey()
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }

    /**
     * Generates new password reset token
     */
    public function generatePasswordResetToken()
    {
        $this->password_reset_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Generates new token for email verification
     */
    public function generateEmailVerificationToken()
    {
        $this->verification_token = Yii::$app->security->generateRandomString() . '_' . time();
    }

    /**
     * Removes password reset token
     */
    public function removePasswordResetToken()
    {
        $this->password_reset_token = null;
    }

    public function isActive(): bool
    {
        return (int)$this->status === self::STATUS_ACTIVE;
    }

    public function getStatusLabel(string $defaultText = '-'): string
    {
        return UserStatusEnum::tryFrom((int)$this->status)?->label() ?? $defaultText;
    }

    public static function getStatusOptions(): array
    {
        return UserStatusEnum::options();
    }

    public static function getRoleOptions(): array
    {
        return UserRoleEnum::options();
    }

    public function getRoleLabel(string $defaultText = '-'): string
    {
        return UserRoleEnum::tryFrom((string)$this->role)?->label() ?? $defaultText;
    }

    public function isAdmin(): bool
    {
        return UserRoleEnum::tryFrom((string)$this->role) === UserRoleEnum::ADMIN;
    }

    public function getSettings(): \yii\db\ActiveQuery
    {
        return $this->hasOne(UserSettings::class, ['user_id' => 'id']);
    }

    public function getActivity(): \yii\db\ActiveQuery
    {
        return $this->hasOne(UserActivity::class, ['user_id' => 'id']);
    }

    public function getOrCreateSettings(): UserSettings
    {
        $settings = $this->settings;
        if ($settings === null) {
            $settings = new UserSettings();
            $settings->user_id = (int)$this->id;
        }

        return $settings;
    }

    public function shouldHideOwnedSets(): bool
    {
        return (bool)($this->settings->hide_owned_sets ?? false);
    }
}
