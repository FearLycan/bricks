<?php

namespace backend\modules\admin\models;

use common\models\User;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class UserSearch extends User
{
    public function rules(): array
    {
        return [
            [['id', 'status'], 'integer'],
            [['username', 'email', 'role', 'created_at', 'updated_at'], 'safe'],
        ];
    }

    public function scenarios()
    {
        return Model::scenarios();
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = User::find()->joinWith('activity');

        $this->load($params);
        if (!$this->validate()) {
            return $this->buildQuery($query);
        }

        $query->andFilterWhere([
            '{{%user}}.id'         => $this->id,
            '{{%user}}.status'     => $this->status,
            '{{%user}}.created_at' => $this->created_at,
            '{{%user}}.updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['like', 'username', $this->username])
            ->andFilterWhere(['like', 'email', $this->email])
            ->andFilterWhere(['role' => $this->role]);

        return $this->buildQuery($query);
    }

    private function buildQuery($query): ActiveDataProvider
    {
        return new ActiveDataProvider([
            'query'      => $query,
            'pagination' => [
                'pageSize' => 20,
            ],
            'sort'       => [
                'defaultOrder' => ['id' => SORT_DESC],
                'attributes'   => [
                    'id',
                    'username',
                    'email',
                    'role',
                    'status',
                    'created_at',
                    'last_login_at' => ['default' => SORT_DESC],
                    'last_seen_at'  => ['default' => SORT_DESC],
                    'active_days'   => ['default' => SORT_DESC],
                ],
            ],
        ]);
    }
}
