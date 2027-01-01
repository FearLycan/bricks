<?php

use backend\components\grid\ActionColumn;
use backend\components\grid\DateColumn;
use backend\components\grid\FilterBar;
use backend\components\grid\GridView;
use backend\modules\admin\models\UserSearch;
use common\models\User;
use yii\helpers\Html;

/**
 * @var yii\web\View                $this
 * @var UserSearch                  $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array{total:int, inactive:int, new30:int, seen7:int, seen30:int} $summary
 */

$this->title = 'Users';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-index">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="ms-auto d-flex gap-2">
            <?= Html::a('Create User', ['create'], ['class' => 'btn btn-sm btn-success']) ?>
        </div>
    </div>

    <p class="admin-sub mb-3">
        <b><?= $summary['total'] ?></b> accounts
        · <b><?= $summary['new30'] ?></b> new in 30 days
        · <b><?= $summary['seen7'] ?></b> seen in 7 days
        · <b><?= $summary['seen30'] ?></b> seen in 30 days
        · <b><?= $summary['inactive'] ?></b> inactive
    </p>

    <?= FilterBar::widget([
        'model'  => $searchModel,
        'fields' => [
            'q'    => 'Name or email',
            'show' => ['All accounts', UserSearch::showOptions()],
        ],
    ]) ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns'      => [
            [
                'attribute' => 'username',
                'label'     => 'User',
                'format'    => 'raw',
                'value'     => static function (User $model): string {
                    $badges = $model->isAdmin() ? ' <span class="badge text-bg-primary">Admin</span>' : '';
                    if (!$model->isActive()) {
                        $badges .= ' <span class="badge text-bg-warning">' . Html::encode($model->getStatusLabel()) . '</span>';
                    }

                    return '<div class="d-flex align-items-center gap-2">'
                        . '<span class="admin-avatar" aria-hidden="true">' . Html::encode(mb_strtoupper(mb_substr($model->username, 0, 1))) . '</span>'
                        . '<div><div>' . Html::a(Html::encode($model->username), ['view', 'id' => $model->id], ['class' => 'admin-name']) . $badges . '</div>'
                        . '<div class="admin-sub">' . Html::encode($model->email) . '</div></div></div>';
                },
            ],
            [
                'class'     => DateColumn::class,
                'attribute' => 'last_seen',
                'label'     => 'Last seen',
                'value'     => static fn(User $model): ?string => $model->activity?->last_seen_at,
                'empty'     => 'no visits yet',
            ],
            [
                'class'     => DateColumn::class,
                'attribute' => 'registered',
                'label'     => 'Registered',
                'value'     => static fn(User $model): string => (string)$model->created_at,
            ],
            ['class' => ActionColumn::class],
        ],
    ]) ?>
</div>
