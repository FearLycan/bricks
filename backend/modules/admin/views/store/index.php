<?php

use backend\components\grid\ActionColumn;
use backend\components\grid\FilterBar;
use backend\components\grid\GridView;
use backend\components\grid\StatusColumn;
use common\enums\StatusEnum;
use common\models\Store;
use yii\helpers\Html;

/**
 * @var yii\web\View                             $this
 * @var backend\modules\admin\models\StoreSearch $searchModel
 * @var yii\data\ActiveDataProvider              $dataProvider
 */

$this->title = 'Stores';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="store-index">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="ms-auto d-flex gap-2">
            <?= Html::a('Create Store', ['create'], ['class' => 'btn btn-sm btn-success']) ?>
        </div>
    </div>

    <?= FilterBar::widget([
        'model'  => $searchModel,
        'fields' => [
            'code' => 'Code',
            'name' => 'Name',
            'url' => 'Address',
            'status' => ['Any status', StatusEnum::options()],
        ],
    ]) ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns'      => [
            [
                'attribute' => 'name',
                'format'    => 'raw',
                'value'     => static fn(Store $model): string => Html::a(Html::encode($model->name ?: '-'), ['view', 'id' => $model->id], ['class' => 'admin-name']),
            ],
            'code',
            'url:url:Address',
            ['class' => StatusColumn::class],
            ['class' => ActionColumn::class],
        ],
    ]) ?>
</div>
