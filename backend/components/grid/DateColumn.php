<?php

namespace backend\components\grid;

use Yii;
use yii\grid\DataColumn;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/**
 * Full date with "3 days ago" below. Takes a database date or a timestamp.
 */
class DateColumn extends DataColumn
{
    public $format = 'raw';
    public string $empty = '-';

    public function getDataCellValue($model, $key, $index)
    {
        $value = $this->value !== null
            ? parent::getDataCellValue($model, $key, $index)
            : ArrayHelper::getValue($model, $this->attribute);

        if ($value === null || $value === '') {
            return '<span class="admin-sub">' . Html::encode($this->empty) . '</span>';
        }

        return '<div class="text-nowrap">' . Html::encode(Yii::$app->formatter->asDatetime($value, 'd MMM yyyy, HH:mm')) . '</div>'
            . '<div class="admin-sub text-nowrap">' . Html::encode(Yii::$app->formatter->asRelativeTime($value)) . '</div>';
    }
}
