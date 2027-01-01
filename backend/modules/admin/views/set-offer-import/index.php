<?php

use backend\components\grid\ActionColumn;
use backend\components\grid\DateColumn;
use backend\components\grid\FilterBar;
use backend\components\grid\GridView;
use backend\modules\admin\models\SetOfferImportSearch;
use common\enums\SetOfferImportStatusEnum;
use common\models\SetOfferImport;
use yii\helpers\Html;

/**
 * @var yii\web\View                $this
 * @var SetOfferImportSearch        $searchModel
 * @var yii\data\ActiveDataProvider $dataProvider
 */

$this->title = 'Import links';
$this->params['breadcrumbs'][] = $this->title;
$currentReturnUrl = (string)\Yii::$app->request->url;
?>
<div class="set-offer-import-index">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= Html::encode($this->title) ?></h1>
    </div>
    <?= FilterBar::widget([
        'model'  => $searchModel,
        'fields' => [
            'setName'       => 'Set name',
            'input_url'     => 'Link',
            'error_message' => 'Error',
            'status'        => ['Any status', SetOfferImportStatusEnum::options()],
        ],
    ]) ?>

    <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'columns'      => [
                    [
                            'attribute' => 'setName',
                            'label'     => 'Set',
                            'format'    => 'raw',
                            'value'     => static function (SetOfferImport $model): string {
                                if ($model->set === null) {
                                    return '-';
                                }

                                $setLabel = trim(($model->set->number ?: '-') . ' ' . ($model->set->name ?: ''));

                                return Html::a(Html::encode($setLabel), ['/admin/set/view', 'id' => $model->set_id, '#' => 'offers'], [
                                        'class' => 'admin-name',
                                ]);
                            },
                    ],
                    [
                            'attribute' => 'input_url',
                            'label'     => 'Link',
                            'format'    => 'raw',
                            'value'     => static function (SetOfferImport $model): string {
                                return Html::a(Html::encode($model->input_url), $model->input_url, [
                                        'target' => '_blank',
                                        'rel'    => 'noopener noreferrer',
                                        'class'  => 'text-break text-decoration-none',
                                ]);
                            },
                    ],
                    [
                            'attribute' => 'status',
                            'format'    => 'raw',
                            'value'     => static function (SetOfferImport $model): string {
                                $statusClass = match ($model->status) {
                                    SetOfferImportStatusEnum::DONE->value => 'text-bg-success',
                                    SetOfferImportStatusEnum::FAILED->value => 'text-bg-danger',
                                    SetOfferImportStatusEnum::AWAITING_REVIEW->value => 'text-bg-warning text-dark',
                                    SetOfferImportStatusEnum::PROCESSING->value => 'text-bg-primary',
                                    default => 'text-bg-secondary',
                                };

                                return Html::tag('span', Html::encode($model->getStatusLabel()), [
                                        'class' => 'badge rounded-pill ' . $statusClass,
                                ]);
                            },
                            'options'   => ['style' => 'width: 120px;'],
                    ],
                    [
                            'attribute' => 'attempts',
                            'options'   => ['style' => 'width: 90px;'],
                    ],
                    [
                            'attribute' => 'error_message',
                            'label'     => 'Error',
                            'value'     => static fn(SetOfferImport $model): string => $model->error_message ?: '-',
                    ],
                    [
                            'class'     => DateColumn::class,
                            'attribute' => 'updated_at',
                            'label'     => 'Updated',
                            'value'     => static fn(SetOfferImport $model): ?string => $model->updated_at ?? $model->created_at,
                    ],
                    [
                            'class'    => ActionColumn::class,
                            'template' => '{accept} {update} {delete}',
                            'buttons'  => [
                                    'accept' => static fn(string $url, SetOfferImport $model): string => $model->status === SetOfferImportStatusEnum::AWAITING_REVIEW->value
                                        ? ActionColumn::post('check2', 'Accept', ['accept', 'id' => $model->id, 'returnUrl' => $currentReturnUrl], 'Accept this link and move it to processing queue?')
                                        : '',
                            ],
                    ],
            ],
    ]) ?>
</div>
