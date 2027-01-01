<?php

namespace backend\components\grid;

use yii\grid\DataColumn;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * Active / inactive switch. The script in the admin layout sends it to <controller>/toggle-status.
 */
class StatusColumn extends DataColumn
{
    public $attribute = 'status';
    public $label = 'Active';
    public $format = 'raw';
    public $options = ['style' => 'width: 100px;'];

    public function getDataCellValue($model, $key, $index)
    {
        return Html::beginForm(['toggle-status', 'id' => $model->id], 'post', ['class' => 'mb-0'])
            . Html::hiddenInput('returnUrl', Url::current())
            . '<div class="form-check form-switch mb-0">'
            . Html::checkbox('status', $model->isActive(), [
                'class'      => 'form-check-input',
                'role'       => 'switch',
                'aria-label' => 'Active',
            ])
            . '</div>'
            . Html::endForm();
    }
}
