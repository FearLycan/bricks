<?php

use backend\components\grid\ActionColumn;
use backend\components\grid\FilterBar;
use backend\components\grid\GridView;
use backend\components\grid\StatusColumn;
use common\enums\StatusEnum;
use common\models\Tag;
use yii\helpers\Html;

/**
 * @var yii\web\View                           $this
 * @var backend\modules\admin\models\TagSearch $searchModel
 * @var yii\data\ActiveDataProvider            $dataProvider
 */

$this->title = 'Tags';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="tag-index">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="ms-auto d-flex gap-2">
            <?= Html::a('Create Tag', ['create'], ['class' => 'btn btn-sm btn-success']) ?>
        </div>
    </div>

    <?= FilterBar::widget([
        'model'  => $searchModel,
        'fields' => [
            'name' => 'Name',
            'status' => ['Any status', StatusEnum::options()],
        ],
    ]) ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns'      => [
            [
                'attribute' => 'name',
                'format'    => 'raw',
                'value'     => static fn(Tag $model): string => Html::a(Html::encode($model->name ?: '-'), ['view', 'id' => $model->id], ['class' => 'admin-name']),
            ],
            ['class' => StatusColumn::class],
            ['class' => ActionColumn::class],
        ],
    ]) ?>
</div>
