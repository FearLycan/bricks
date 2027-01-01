<?php

namespace common\components;

use common\helpers\RateLimiter;
use common\models\LoginForm;
use common\models\User;
use Yii;

/**
 * Protects the login forms (frontend and backend) against password guessing.
 *
 * - per address: 5 failed attempts, then 15 minutes of pause. A successful login
 *   takes back only its own attempt, so nobody clears the counter by signing in
 *   to an account of their own between guesses;
 * - per account: 10 failed attempts from any addresses, then 15 minutes of pause.
 *   A password reset lifts it at once (unlock()).
 *
 * Attempts are counted before the password is checked, so parallel requests
 * cannot get extra tries.
 */
class LoginGuard
{
    public const WINDOW = 900;
    public const MAX_PER_IP = 5;
    public const MAX_PER_ACCOUNT = 10;

    /**
     * @return bool|null true = signed in, false = refused (errors are in the form),
     *                   null = too many attempts from this address
     */
    public static function login(LoginForm $form, string $ip): ?bool
    {
        // Empty fields are not a guess: do not count them.
        if (!$form->validate(['username'])) {
            return false;
        }

        $ipKey = 'login:ip:' . $ip;
        if (!RateLimiter::hit($ipKey, self::MAX_PER_IP, self::WINDOW)) {
            return null;
        }

        $user = $form->findUser();
        $accountKey = self::accountKey($user, (string)$form->username);
        if (!RateLimiter::hit($accountKey, self::MAX_PER_ACCOUNT, self::WINDOW)) {
            $form->addError('password', Yii::t(
                'app',
                'Too many failed attempts on this account. Try again in {minutes} minutes or reset your password.',
                ['minutes' => self::WINDOW / 60]
            ));

            return false;
        }

        if (!$form->login()) {
            return false;
        }

        RateLimiter::release($ipKey, self::WINDOW);
        RateLimiter::reset($accountKey);

        return true;
    }

    /**
     * Lifts the block of an account, after a password reset.
     */
    public static function unlock(User $user): void
    {
        RateLimiter::reset(self::accountKey($user, ''));
    }

    /**
     * Unknown logins are counted the same way: the block must not tell which accounts exist.
     */
    private static function accountKey(?User $user, string $login): string
    {
        return $user !== null
            ? 'login:account:' . $user->id
            : 'login:unknown:' . md5(mb_strtolower(trim($login)));
    }
}
