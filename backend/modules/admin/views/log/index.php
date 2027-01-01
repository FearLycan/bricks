<?php

use backend\components\grid\ActionColumn;
use backend\components\grid\DateColumn;
use backend\components\grid\FilterBar;
use backend\components\grid\GridView;
use backend\modules\admin\models\LogSearch;
use common\models\Log;
use yii\helpers\Html;

/**
 * @var yii\web\View                $this
 * @var LogSearch                   $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 * @var array<string,int>           $totals
 */

$this->title = 'Logs';
$this->params['breadcrumbs'][] = $this->title;
$currentReturnUrl = (string)Yii::$app->request->url;
?>
<div class="log-index">
    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
        <div>
            <h1 class="mb-1"><?= Html::encode($this->title) ?></h1>
            <div class="admin-sub">Errors and warnings collected from console, backend and frontend.</div>
        </div>
        <div class="ms-auto d-flex gap-2 flex-wrap">
            <?= Html::beginForm(['/admin/log/mark-all'], 'post', ['class' => 'd-inline']) ?>
            <?= Html::submitButton('<i class="bi bi-check2-all"></i> Mark all resolved', [
                'class'        => 'btn btn-sm btn-outline-secondary',
                'data-confirm' => 'Mark every unresolved entry as resolved?',
            ]) ?>
            <?= Html::endForm() ?>
            <?= Html::beginForm(['/admin/log/clear-resolved'], 'post', ['class' => 'd-inline']) ?>
            <?= Html::submitButton('<i class="bi bi-trash3"></i> Delete resolved', [
                'class'        => 'btn btn-sm btn-outline-warning',
                'data-confirm' => 'Permanently delete all resolved entries?',
            ]) ?>
            <?= Html::endForm() ?>
            <?= Html::beginForm(['/admin/log/clear-all'], 'post', ['class' => 'd-inline']) ?>
            <?= Html::submitButton('<i class="bi bi-trash"></i> Delete all', [
                'class'        => 'btn btn-sm btn-outline-danger',
                'data-confirm' => 'Permanently delete EVERY log entry? This cannot be undone.',
            ]) ?>
            <?= Html::endForm() ?>
        </div>
    </div>

    <p class="admin-sub mb-3">
        <b><?= (int)$totals['total'] ?></b> entries
        · <b><?= (int)$totals['errors'] ?></b> open errors
        · <b><?= (int)$totals['warnings'] ?></b> open warnings
        · <b><?= (int)$totals['resolved'] ?></b> resolved
    </p>

    <?= FilterBar::widget([
        'model'  => $searchModel,
        'fields' => [
            'message'     => 'Message',
            'category'    => 'Category',
            'level'       => ['Any level', Log::levelOptions()],
            'source'      => ['Any source', Log::sourceOptions()],
            'resolved'    => ['Open and resolved', ['0' => 'Open', '1' => 'Resolved']],
            'createdFrom' => ['From', 'datetime-local'],
            'createdTo'   => ['To', 'datetime-local'],
        ],
    ]) ?>

    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns'      => [
            [
                'attribute' => 'level',
                'format'    => 'raw',
                'value'     => static function (Log $model): string {
                    $cssClass = match ($model->level) {
                        Log::LEVEL_ERROR   => 'text-bg-danger',
                        Log::LEVEL_WARNING => 'text-bg-warning text-dark',
                        Log::LEVEL_INFO    => 'text-bg-info text-dark',
                        default            => 'text-bg-secondary',
                    };
                    return Html::tag('span', Html::encode($model->getLevelLabel()), [
                        'class' => 'badge rounded-pill ' . $cssClass,
                    ]);
                },
                'options'   => ['style' => 'width: 110px;'],
            ],
            [
                'attribute' => 'source',
                'value'     => static fn(Log $model): string => $model->getSourceLabel(),
                'options'   => ['style' => 'width: 130px;'],
            ],
            [
                'attribute' => 'message',
                'format'    => 'raw',
                'value'     => static function (Log $model): string {
                    return Html::a(
                        Html::encode($model->getShortMessage(160)),
                        ['view', 'id' => $model->id],
                        ['class' => 'admin-name text-break']
                    ) . ($model->category ? '<div class="admin-sub text-break">' . Html::encode($model->category) . '</div>' : '');
                },
            ],
            [
                'class'     => DateColumn::class,
                'attribute' => 'created_at',
                'label'     => 'Time',
            ],
            [
                'label'   => 'Status',
                'format'  => 'raw',
                'value'   => static function (Log $model): string {
                    if ($model->isResolved()) {
                        return '<span class="badge rounded-pill text-bg-success">Resolved</span>';
                    }
                    return '<span class="badge rounded-pill text-bg-secondary">Open</span>';
                },
                'options' => ['style' => 'width: 110px;'],
            ],
            [
                'class'    => ActionColumn::class,
                'template' => '{view} {resolve} {delete}',
                'buttons'  => [
                    'resolve' => static fn(string $url, Log $model): string => $model->isResolved()
                        ? ''
                        : ActionColumn::post('check2', 'Mark resolved', ['mark-resolved', 'id' => $model->id], null, '', ['returnUrl' => $currentReturnUrl]),
                ],
            ],
        ],
    ]) ?>
</div>
