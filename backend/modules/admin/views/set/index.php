<?php

use backend\components\grid\ActionColumn;
use backend\components\grid\DateColumn;
use backend\components\grid\FilterBar;
use backend\components\grid\GridView;
use backend\components\grid\StatusColumn;
use common\enums\StatusEnum;
use common\models\Set;
use yii\helpers\Html;

/**
 * @var yii\web\View                           $this
 * @var backend\modules\admin\models\SetSearch $searchModel
 * @var yii\data\ActiveDataProvider            $dataProvider
 */

$this->title = 'Sets';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="set-index">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="ms-auto d-flex gap-2">
            <?= Html::a('Create Set', ['create'], ['class' => 'btn btn-sm btn-success']) ?>
        </div>
    </div>

    <?= FilterBar::widget([
        'model'  => $searchModel,
        'fields' => [
            'number' => 'Number',
            'name' => 'Name',
            'theme_id' => ['Any theme', Set::getAvailableThemesList()],
            'status' => ['Any status', StatusEnum::options()],
        ],
    ]) ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns'      => [
            'number',
            [
                'attribute' => 'name',
                'format'    => 'raw',
                'value'     => static fn(Set $model): string => Html::a(Html::encode($model->name ?: '-'), ['view', 'id' => $model->id], ['class' => 'admin-name']),
            ],
            [
                'attribute' => 'theme_id',
                'label'     => 'Theme',
                'value'     => static fn(Set $model): string => $model->theme->name ?? '-',
            ],
            ['class' => DateColumn::class, 'attribute' => 'created_at', 'label' => 'Created'],
            ['class' => DateColumn::class, 'attribute' => 'updated_at', 'label' => 'Updated'],
            ['class' => StatusColumn::class],
            ['class' => ActionColumn::class],
        ],
    ]) ?>
</div>
