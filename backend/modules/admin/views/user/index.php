<?php

use backend\modules\admin\models\UserSearch;
use common\models\User;
use yii\bootstrap5\LinkPager;
use yii\grid\GridView;
use yii\helpers\Html;

/**
 * @var yii\web\View                $this
 * @var UserSearch                  $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array{total:int, inactive:int, new30:int, seen7:int, seen30:int} $summary
 */

$this->title = 'Users';
$this->params['breadcrumbs'][] = $this->title;

$date = static function (?string $date, string $empty): string {
    if ($date === null) {
        return '<span class="user-list-sub">' . Html::encode($empty) . '</span>';
    }

    return '<div class="text-nowrap">' . Html::encode(Yii::$app->formatter->asDatetime($date, 'd MMM yyyy, HH:mm')) . '</div>'
        . '<div class="user-list-sub">' . Html::encode(Yii::$app->formatter->asRelativeTime($date)) . '</div>';
};
?>
<div class="user-index">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="ms-auto d-flex gap-2">
            <?= Html::a('Create User', ['create'], ['class' => 'btn btn-sm btn-success']) ?>
        </div>
    </div>

    <p class="user-list-sub mb-3">
        <b><?= $summary['total'] ?></b> accounts
        · <b><?= $summary['new30'] ?></b> new in 30 days
        · <b><?= $summary['seen7'] ?></b> seen in 7 days
        · <b><?= $summary['seen30'] ?></b> seen in 30 days
        · <b><?= $summary['inactive'] ?></b> inactive
    </p>

    <?= Html::beginForm(['index'], 'get', ['class' => 'd-flex flex-wrap gap-2 mb-3']) ?>
        <?= Html::textInput('q', $searchModel->q, [
            'class'       => 'form-control form-control-sm user-list-search',
            'type'        => 'search',
            'placeholder' => 'Name or email',
            'aria-label'  => 'Name or email',
        ]) ?>
        <?= Html::dropDownList('show', $searchModel->show, UserSearch::showOptions(), [
            'class'      => 'form-select form-select-sm w-auto',
            'prompt'     => 'All accounts',
            'aria-label' => 'Show',
            'onchange'   => 'this.form.submit()',
        ]) ?>
        <?= Html::hiddenInput('sort', Yii::$app->request->get('sort'), ['disabled' => !is_string(Yii::$app->request->get('sort'))]) ?>
        <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
    <?= Html::endForm() ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'layout'       => "<div class=\"table-responsive\">{items}</div>\n{pager}",
        'tableOptions' => ['class' => 'table align-middle user-list'],
        'emptyText'    => 'No accounts match.',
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
                        . '<span class="user-list-avatar" aria-hidden="true">' . Html::encode(mb_strtoupper(mb_substr($model->username, 0, 1))) . '</span>'
                        . '<div><div>' . Html::a(Html::encode($model->username), ['view', 'id' => $model->id], ['class' => 'user-list-name']) . $badges . '</div>'
                        . '<div class="user-list-sub">' . Html::encode($model->email) . '</div></div></div>';
                },
            ],
            [
                'attribute' => 'last_seen',
                'label'     => 'Last seen',
                'format'    => 'raw',
                'value'     => static fn(User $model): string => $date($model->activity?->last_seen_at, 'no visits yet'),
            ],
            [
                'attribute' => 'registered',
                'label'     => 'Registered',
                'format'    => 'raw',
                'value'     => static fn(User $model): string => $date($model->created_at, '-'),
            ],
            [
                'format'         => 'raw',
                'contentOptions' => ['class' => 'text-end'],
                'value'          => static fn(User $model): string => Html::a('Details', ['view', 'id' => $model->id], ['class' => 'btn btn-sm btn-outline-secondary']),
            ],
        ],
        'pager' => [
            'class' => LinkPager::class,
            'options' => ['class' => 'pagination justify-content-center mt-4'],
        ],
    ]) ?>
</div>
