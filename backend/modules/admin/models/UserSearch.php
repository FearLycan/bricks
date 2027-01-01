<?php

namespace backend\modules\admin\models;

use common\enums\UserRoleEnum;
use common\models\User;
use common\models\UserActivity;
use yii\base\Model;
use yii\data\ActiveDataProvider;
use yii\db\Expression;

/**
 * Users list: one search box (name or e-mail) and one filter.
 */
class UserSearch extends Model
{
    public ?string $q = null;
    public ?string $show = null;

    public function rules(): array
    {
        return [
            ['q', 'trim'],
            ['q', 'string', 'max' => 255],
            ['show', 'in', 'range' => array_keys(self::showOptions())],
        ];
    }

    public function formName(): string
    {
        return '';
    }

    public static function showOptions(): array
    {
        return [
            'active'   => 'Active',
            'inactive' => 'Inactive',
            'admins'   => 'Admins',
        ];
    }

    public function search(array $params): ActiveDataProvider
    {
        $user = User::tableName();
        $query = User::find()->joinWith('activity');

        $this->load($params);
        if ($this->validate()) {
            $query->andFilterWhere(['or', ['like', "$user.username", $this->q], ['like', "$user.email", $this->q]]);
            match ($this->show) {
                'active'   => $query->andWhere(["$user.status" => User::STATUS_ACTIVE]),
                'inactive' => $query->andWhere(["$user.status" => User::STATUS_INACTIVE]),
                'admins'   => $query->andWhere(["$user.role" => UserRoleEnum::ADMIN->value]),
                default    => null,
            };
        }

        // Accounts never seen go last in both directions.
        $seen = UserActivity::tableName() . '.[[last_seen_at]]';

        return new ActiveDataProvider([
            'query'      => $query,
            'pagination' => ['pageSize' => 20],
            'sort'       => [
                'defaultOrder' => ['registered' => SORT_DESC],
                'attributes'   => [
                    'username'   => [
                        'asc'  => ["$user.username" => SORT_ASC],
                        'desc' => ["$user.username" => SORT_DESC],
                    ],
                    'last_seen'  => [
                        'asc'     => [new Expression("$seen IS NULL, $seen ASC, $user.id ASC")],
                        'desc'    => [new Expression("$seen IS NULL, $seen DESC, $user.id DESC")],
                        'default' => SORT_DESC,
                    ],
                    'registered' => [
                        'asc'     => ["$user.created_at" => SORT_ASC, "$user.id" => SORT_ASC],
                        'desc'    => ["$user.created_at" => SORT_DESC, "$user.id" => SORT_DESC],
                        'default' => SORT_DESC,
                    ],
                ],
            ],
        ]);
    }
}
