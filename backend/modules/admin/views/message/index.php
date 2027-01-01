<?php

use backend\components\grid\ActionColumn;
use backend\components\grid\DateColumn;
use backend\components\grid\GridView;
use yii\helpers\Html;

/**
 * @var yii\web\View $this
 * @var yii\data\ActiveDataProvider $dataProvider
 */

$this->title = 'Messages';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="message-index">
    <h1 class="mb-1"><?= Html::encode($this->title) ?></h1>
    <p class="admin-sub mb-3">Everything sent through the contact form.</p>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns'      => [
            [
                'attribute' => 'name',
                'label'     => 'From',
                'format'    => 'raw',
                'value'     => static fn($m): string => '<div>' . Html::encode($m->name) . '</div><div class="admin-sub">' . Html::encode($m->email) . '</div>',
            ],
            [
                'attribute' => 'subject',
                'format'    => 'raw',
                'value'     => static fn($m): string => Html::a(Html::encode($m->subject), ['view', 'id' => $m->id], ['class' => 'admin-name'])
                    . ($m->read_at === null ? ' <span class="badge text-bg-primary">New</span>' : ''),
            ],
            ['class' => DateColumn::class, 'attribute' => 'created_at', 'label' => 'Received'],
            ['attribute' => 'lang', 'label' => 'Language'],
            ['class' => ActionColumn::class, 'template' => '{view}'],
        ],
    ]) ?>
</div>
