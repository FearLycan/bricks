<?php

use backend\components\grid\ActionColumn;
use backend\components\grid\FilterBar;
use backend\components\grid\GridView;
use backend\components\grid\StatusColumn;
use common\enums\StatusEnum;
use common\models\Theme;
use yii\helpers\Html;

/**
 * @var yii\web\View                             $this
 * @var backend\modules\admin\models\ThemeSearch $searchModel
 * @var yii\data\ActiveDataProvider              $dataProvider
 * @var array<int, string>                       $groupsList
 * @var array<int, string>                       $parentsList
 */

$this->title = 'Themes';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="theme-index">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
        <div class="ms-auto d-flex gap-2">
            <?= Html::a('Create Theme', ['create'], ['class' => 'btn btn-sm btn-success']) ?>
        </div>
    </div>

    <?= FilterBar::widget([
        'model'  => $searchModel,
        'fields' => [
            'name' => 'Name',
            'group_id' => ['Any group', $groupsList],
            'parent_id' => ['Any parent', $parentsList],
            'status' => ['Any status', StatusEnum::options()],
        ],
    ]) ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns'      => [
            [
                'attribute' => 'name',
                'format'    => 'raw',
                'value'     => static fn(Theme $model): string => Html::a(Html::encode($model->name ?: '-'), ['view', 'id' => $model->id], ['class' => 'admin-name']),
            ],
            [
                'attribute' => 'group_id',
                'label'     => 'Group',
                'value'     => static fn(Theme $model): string => $model->group->name ?? '-',
            ],
            [
                'attribute' => 'parent_id',
                'label'     => 'Parent',
                'value'     => static fn(Theme $model): string => $model->parent->name ?? '-',
            ],
            ['class' => StatusColumn::class],
            ['class' => ActionColumn::class],
        ],
    ]) ?>
</div>
