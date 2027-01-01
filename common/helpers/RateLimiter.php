<?php

namespace common\helpers;

use Yii;
use yii\mutex\FileMutex;

/**
 * Cache-backed rate limiter. The window restarts with every counted attempt;
 * refused attempts are not counted, so a block always ends after the window.
 *
 * Usage:
 *   if (!RateLimiter::hit('login:' . $ip, 5, 900)) { // 5 attempts per 15 min
 *       throw new TooManyRequestsHttpException();
 *   }
 */
class RateLimiter
{
    private static ?FileMutex $mutex = null;

    /**
     * Increments the counter for the given key and returns true if the request
     * is within the allowed window, false if the limit has been exceeded.
     */
    public static function hit(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        return self::locked($key, static function (string $cacheKey) use ($maxAttempts, $windowSeconds): bool {
            $count = (int)Yii::$app->cache->get($cacheKey);
            if ($count >= $maxAttempts) {
                return false;
            }

            Yii::$app->cache->set($cacheKey, $count + 1, $windowSeconds);

            return true;
        });
    }

    /**
     * Takes back one attempt counted by hit() (e.g. the login turned out fine).
     */
    public static function release(string $key, int $windowSeconds): void
    {
        self::locked($key, static function (string $cacheKey) use ($windowSeconds): bool {
            $count = (int)Yii::$app->cache->get($cacheKey);
            if ($count > 1) {
                Yii::$app->cache->set($cacheKey, $count - 1, $windowSeconds);
            } else {
                Yii::$app->cache->delete($cacheKey);
            }

            return true;
        });
    }

    /**
     * Resets the counter for a given key.
     */
    public static function reset(string $key): void
    {
        Yii::$app->cache->delete(self::cacheKey($key));
    }

    /**
     * Read and write of the counter under a lock: parallel requests must not
     * all read the same value and slip past the limit.
     *
     * @param callable(string):bool $callback
     */
    private static function locked(string $key, callable $callback): bool
    {
        $cacheKey = self::cacheKey($key);
        self::$mutex ??= new FileMutex(['mutexPath' => '@runtime/mutex']);
        // A few shared lock files instead of one per address.
        $lock = 'rate-limit-' . (abs(crc32($cacheKey)) % 64);
        $acquired = self::$mutex->acquire($lock, 3);

        try {
            return $callback($cacheKey);
        } finally {
            if ($acquired) {
                self::$mutex->release($lock);
            }
        }
    }

    private static function cacheKey(string $key): string
    {
        return 'rl:' . $key;
    }
}
