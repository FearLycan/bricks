<?php

namespace backend\modules\admin\services;

use common\models\OwnedSet;
use common\models\SetReview;
use common\models\User;
use common\models\UserActivity;
use common\models\Wishlist;
use yii\db\Expression;

/**
 * Numbers for the Users pages of the admin panel.
 */
class UserStats
{
    /**
     * @return array{total:int, inactive:int, new30:int, seen7:int, seen30:int}
     */
    public static function summary(): array
    {
        $seen = static fn(int $days): int => (int)UserActivity::find()
            ->where(['>=', 'last_seen_at', new Expression("NOW() - INTERVAL {$days} DAY")])->count();
        $total = (int)User::find()->where(['!=', 'status', User::STATUS_DELETED])->count();
        $inactive = (int)User::find()->where(['status' => User::STATUS_INACTIVE])->count();
        $new = (int)User::find()->where(['>=', 'created_at', new Expression('NOW() - INTERVAL 30 DAY')])->count();

        return [
            'total'    => $total,
            'inactive' => $inactive,
            'new30'    => $new,
            'seen7'    => $seen(7),
            'seen30'   => $seen(30),
        ];
    }

    /**
     * Lists and reviews of one user.
     *
     * @return array{owned:int, wishlist:int, reviews:int}
     */
    public static function content(int $userId): array
    {
        return [
            'owned'    => (int)OwnedSet::find()->where(['user_id' => $userId])->count(),
            'wishlist' => (int)Wishlist::find()->where(['user_id' => $userId])->count(),
            'reviews'  => (int)SetReview::find()->where(['user_id' => $userId])->count(),
        ];
    }
}
