<?php

use common\models\User;
use common\models\UserActivity;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\DetailView;

/**
 * @var yii\web\View $this
 * @var User         $model
 * @var array{owned:int, wishlist:int, reviews:int} $content
 */

$this->title = $model->username;
$this->params['breadcrumbs'][] = ['label' => 'Users', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-view">
    <div class="d-flex align-items-center gap-2 mb-4">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="ms-auto d-flex gap-2">
            <?= Html::a('Back to list', ['index'], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
            <?= Html::a('Update', ['update', 'id' => $model->id], ['class' => 'btn btn-sm btn-primary']) ?>
            <?= Html::beginForm(['toggle-status', 'id' => $model->id], 'post', ['class' => 'd-inline']) ?>
                <?= Html::hiddenInput('status', $model->isActive() ? '0' : '1') ?>
                <?= Html::hiddenInput('returnUrl', Url::to(['view', 'id' => $model->id])) ?>
                <button type="submit" class="btn btn-sm btn-outline-secondary"><?= $model->isActive() ? 'Deactivate' : 'Activate' ?></button>
            <?= Html::endForm() ?>
            <?= Html::a('Delete', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-sm btn-outline-danger',
                'data' => [
                    'confirm' => 'Are you sure you want to delete this item?',
                    'method' => 'post',
                ],
            ]) ?>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <span class="badge rounded-pill <?= $model->isActive() ? 'text-bg-success' : 'text-bg-danger' ?>">Status: <?= Html::encode($model->getStatusLabel()) ?></span>
        <span class="badge rounded-pill text-bg-primary">Role: <?= Html::encode($model->getRoleLabel()) ?></span>
    </div>

    <?= DetailView::widget([
        'model' => $model,
        'options' => ['class' => 'table table-sm detail-view backend-detail-view'],
        'attributes' => [
            'id',
            'username',
            'email:email',
            [
                'attribute' => 'role',
                'value' => $model->getRoleLabel(),
            ],
            [
                'attribute' => 'status',
                'value' => $model->getStatusLabel(),
            ],
            'created_at:datetime',
            'updated_at:datetime',
        ],
    ]) ?>

    <h2 class="h5 mt-4 mb-3">Activity</h2>
    <?php $activity = $model->activity ?? new UserActivity(); ?>
    <?= DetailView::widget([
        'model' => $activity,
        'options' => ['class' => 'table table-sm detail-view backend-detail-view'],
        'attributes' => [
            'email_verified_at:datetime',
            'last_login_at:datetime',
            ['attribute' => 'login_count', 'value' => (int)$activity->login_count],
            'last_seen_at:datetime',
            ['attribute' => 'active_days', 'value' => (int)$activity->active_days],
            'signup_language',
            'last_language',
            'last_device',
            ['label' => 'Owned sets', 'value' => $content['owned']],
            ['label' => 'Wishlist', 'value' => $content['wishlist']],
            ['label' => 'Reviews', 'value' => $content['reviews']],
        ],
    ]) ?>
    <p class="text-body-secondary small">Collected since 1 January 2027. "Last seen" is saved at most every 10 minutes and only for visits while signed in.</p>
</div>
