<?php

namespace common\models;

use Throwable;
use Yii;
use yii\db\ActiveRecord;
use yii\db\Expression;

/**
 * Account statistics shown in the admin panel.
 *
 * @property int         $user_id
 * @property string|null $email_verified_at
 * @property string|null $last_login_at
 * @property int         $login_count
 * @property string|null $last_seen_at
 * @property int         $active_days     days with at least one visit while signed in
 * @property string|null $signup_language
 * @property string|null $last_language
 * @property string|null $last_device     desktop / mobile / tablet
 */
class UserActivity extends ActiveRecord
{
    /** A visit is written at most once per this many seconds. */
    private const SEEN_EVERY = 600;

    private const SESSION_KEY = 'user-activity-seen';

    public static function tableName(): string
    {
        return '{{%user_activity}}';
    }

    public function attributeLabels(): array
    {
        return [
            'email_verified_at' => 'Email confirmed',
            'last_login_at'     => 'Last login',
            'login_count'       => 'Logins',
            'last_seen_at'      => 'Last seen',
            'active_days'       => 'Active days',
            'signup_language'   => 'Language at sign-up',
            'last_language'     => 'Language used last',
            'last_device'       => 'Device used last',
        ];
    }

    public static function recordSignup(int $userId, string $language): void
    {
        self::store($userId, ['signup_language' => $language], ['signup_language' => $language]);
    }

    public static function recordVerified(int $userId): void
    {
        $now = new Expression('NOW()');
        self::store($userId, ['email_verified_at' => $now], ['email_verified_at' => $now]);
    }

    /** A sign-in with a password (or the confirmation link), not a return by the "remember me" cookie. */
    public static function recordLogin(int $userId): void
    {
        $now = new Expression('NOW()');
        self::store($userId, ['last_login_at' => $now, 'login_count' => 1], [
            'last_login_at' => $now,
            'login_count'   => new Expression('[[login_count]] + 1'),
        ]);
    }

    /** Called on every page; the session keeps it to one write per 10 minutes. */
    public static function recordSeen(int $userId): void
    {
        $session = Yii::$app->session;
        $last = $session->get(self::SESSION_KEY);
        if (is_array($last) && $last[0] === $userId && $last[1] > time() - self::SEEN_EVERY) {
            return;
        }
        $session->set(self::SESSION_KEY, [$userId, time()]);

        $values = [
            'last_seen_at'  => new Expression('NOW()'),
            'last_language' => substr((string)Yii::$app->language, 0, 5),
            'last_device'   => self::device((string)Yii::$app->request->userAgent),
        ];
        // active_days goes first: MySQL assigns in order, and it needs the old last_seen_at.
        self::store($userId, $values + ['active_days' => 1], [
            'active_days' => new Expression('[[active_days]] + IF([[last_seen_at]] IS NULL OR DATE([[last_seen_at]]) < CURDATE(), 1, 0)'),
        ] + $values);
    }

    public static function device(string $userAgent): string
    {
        if (preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $userAgent)) {
            return 'tablet';
        }

        return preg_match('/Mobi|iPhone|Android/i', $userAgent) ? 'mobile' : 'desktop';
    }

    /** Statistics must never break a page or a sign-in. */
    private static function store(int $userId, array $insert, array $update): void
    {
        try {
            self::getDb()->createCommand()->upsert(self::tableName(), ['user_id' => $userId] + $insert, $update)->execute();
        } catch (Throwable $e) {
            Yii::warning('User activity not saved: ' . $e->getMessage(), __METHOD__);
        }
    }
}
