<?php

namespace backend\modules\admin\services;

use common\models\OwnedSet;
use common\models\SetReview;
use common\models\User;
use common\models\UserActivity;
use common\models\Wishlist;
use yii\db\Expression;
use yii\db\Query;

/**
 * Numbers for the Users pages of the admin panel.
 */
class UserStats
{
    /**
     * @return array<int, array{label:string, value:int, hint:string}>
     */
    public static function summary(): array
    {
        $seen = static fn(int $days): int => (int)UserActivity::find()
            ->where(['>=', 'last_seen_at', new Expression("NOW() - INTERVAL {$days} DAY")])->count();
        $total = (int)User::find()->where(['!=', 'status', User::STATUS_DELETED])->count();
        $inactive = (int)User::find()->where(['status' => User::STATUS_INACTIVE])->count();
        $new = (int)User::find()->where(['>=', 'created_at', new Expression('NOW() - INTERVAL 30 DAY')])->count();

        return [
            ['label' => 'Accounts', 'value' => $total, 'hint' => "{$inactive} inactive (email not confirmed)"],
            ['label' => 'New', 'value' => $new, 'hint' => 'registered in the last 30 days'],
            ['label' => 'Seen in 7 days', 'value' => $seen(7), 'hint' => 'visited while signed in'],
            ['label' => 'Seen in 30 days', 'value' => $seen(30), 'hint' => 'visited while signed in'],
        ];
    }

    /**
     * Lists and reviews per user.
     *
     * @param int[] $userIds
     * @return array<int, array{owned:int, wishlist:int, reviews:int}>
     */
    public static function content(array $userIds): array
    {
        $out = array_fill_keys($userIds, ['owned' => 0, 'wishlist' => 0, 'reviews' => 0]);
        foreach (['owned' => OwnedSet::tableName(), 'wishlist' => Wishlist::tableName(), 'reviews' => SetReview::tableName()] as $key => $table) {
            $rows = (new Query())->select(['c' => 'COUNT(*)', 'user_id'])->from($table)
                ->where(['user_id' => $userIds])->groupBy('user_id')->indexBy('user_id')->column();
            foreach ($rows as $userId => $count) {
                $out[$userId][$key] = (int)$count;
            }
        }

        return $out;
    }
}
