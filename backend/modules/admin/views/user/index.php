<?php

use common\models\User;
use yii\bootstrap5\LinkPager;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * @var yii\web\View                            $this
 * @var backend\modules\admin\models\UserSearch $searchModel
 * @var yii\data\ActiveDataProvider             $dataProvider
 * @var array<int, array{label:string, value:int, hint:string}> $summary
 * @var array<int, array{owned:int, wishlist:int, reviews:int}> $content
 */

$this->title = 'Users';
$this->params['breadcrumbs'][] = $this->title;

$when = static fn(?string $date): string => $date === null
    ? '<span class="text-body-secondary">no data</span>'
    : Html::tag('span', Html::encode(Yii::$app->formatter->asRelativeTime($date)), ['title' => Yii::$app->formatter->asDatetime($date)]);
$accents = ['dashboard-stat-card-primary', 'dashboard-stat-card-success', 'dashboard-stat-card-info', 'dashboard-stat-card-violet'];
?>
<div class="user-index">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="ms-auto d-flex gap-2">
            <?= Html::a('Create User', ['create'], ['class' => 'btn btn-sm btn-success']) ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ($summary as $i => $stat): ?>
            <div class="col-sm-6 col-xl-3">
                <div class="card shadow-sm border-0 h-100 dashboard-stat-card <?= $accents[$i % count($accents)] ?>">
                    <div class="card-body">
                        <div class="small text-uppercase mb-2 dashboard-stat-label"><?= Html::encode($stat['label']) ?></div>
                        <div class="display-6 fw-semibold mb-1 dashboard-stat-value"><?= (int)$stat['value'] ?></div>
                        <div class="small dashboard-stat-hint"><?= Html::encode($stat['hint']) ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'filterModel' => $searchModel,
        'columns' => [
            'username',
            'email:email',
            [
                'attribute' => 'role',
                'filter' => User::getRoleOptions(),
                'value' => static fn(User $model): string => $model->getRoleLabel(),
            ],
            [
                'attribute' => 'status',
                'filter' => User::getStatusOptions(),
                'format' => 'raw',
                'value' => static function (User $model): string {
                    return Html::beginForm(['toggle-status', 'id' => $model->id], 'post', ['class' => 'mb-0 d-flex justify-content-center']) .
                        Html::hiddenInput('returnUrl', Url::current()) .
                        '<div class="form-check form-switch mb-0">' .
                        Html::checkbox('status', $model->isActive(), [
                            'class' => 'form-check-input',
                            'role'  => 'switch',
                            'label' => '',
                        ]) .
                        '</div>' .
                        Html::endForm();
                },
                'options' => ['style' => 'width: 120px;'],
            ],
            [
                'attribute' => 'created_at',
                'label'     => 'Registered',
                'filter'    => false,
                'format'    => 'raw',
                'value'     => static fn(User $model): string => $when($model->created_at),
            ],
            [
                'attribute' => 'last_login_at',
                'label'     => 'Last login',
                'filter'    => false,
                'format'    => 'raw',
                'value'     => static fn(User $model): string => $when($model->activity?->last_login_at),
            ],
            [
                'attribute' => 'last_seen_at',
                'label'     => 'Last seen',
                'filter'    => false,
                'format'    => 'raw',
                'value'     => static fn(User $model): string => $when($model->activity?->last_seen_at),
            ],
            [
                'attribute' => 'active_days',
                'label'     => 'Active days',
                'filter'    => false,
                'value'     => static fn(User $model): int => (int)$model->activity?->active_days,
            ],
            ['label' => 'Owned', 'value' => static fn(User $model): int => $content[$model->id]['owned'] ?? 0],
            ['label' => 'Wishlist', 'value' => static fn(User $model): int => $content[$model->id]['wishlist'] ?? 0],
            ['label' => 'Reviews', 'value' => static fn(User $model): int => $content[$model->id]['reviews'] ?? 0],
            [
                'class' => ActionColumn::class,
                'template' => '{view} {update} {delete}',
                'options' => ['style' => 'width: 150px;'],
                'buttons' => [
                    'view' => static function (string $url): string {
                        return Html::a('<i class="bi bi-eye"></i>', $url, ['class' => 'btn btn-sm btn-outline-secondary', 'title' => 'View']);
                    },
                    'update' => static function (string $url): string {
                        return Html::a('<i class="bi bi-pencil"></i>', $url, ['class' => 'btn btn-sm btn-outline-primary', 'title' => 'Update']);
                    },
                    'delete' => static function (string $url): string {
                        return Html::a('<i class="bi bi-trash"></i>', $url, [
                            'class' => 'btn btn-sm btn-outline-danger',
                            'title' => 'Delete',
                            'data-method' => 'post',
                            'data-confirm' => 'Are you sure you want to delete this item?',
                        ]);
                    },
                ],
            ],
        ],
        'pager' => [
            'class' => LinkPager::class,
            'options' => ['class' => 'pagination justify-content-center mt-4'],
        ],
    ]) ?>
</div>
