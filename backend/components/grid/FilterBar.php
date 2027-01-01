<?php

namespace backend\components\grid;

use Yii;
use yii\base\Model;
use yii\base\Widget;
use yii\helpers\Html;

/**
 * Filters above a list, one line.
 *
 * fields: attribute => 'Placeholder' (text), ['prompt', [value => label]] (select, filters at once)
 * or ['label', 'datetime-local'] (any other input type).
 */
class FilterBar extends Widget
{
    public Model $model;
    public array $fields = [];

    public function run(): string
    {
        $active = false;
        $out = Html::beginForm(['index'], 'get', ['class' => 'd-flex flex-wrap align-items-center gap-2 mb-3']);

        foreach ($this->fields as $attribute => $field) {
            $active = $active || (string)$this->model->$attribute !== '';
            if (is_string($field)) {
                $out .= Html::activeInput('search', $this->model, $attribute, [
                    'class'       => 'form-control form-control-sm admin-filter-text',
                    'placeholder' => $field,
                    'aria-label'  => $field,
                ]);
            } elseif (is_array($field[1])) {
                $out .= Html::activeDropDownList($this->model, $attribute, $field[1], [
                    'class'      => 'form-select form-select-sm admin-filter-select',
                    'prompt'     => $field[0],
                    'aria-label' => $field[0],
                    'onchange'   => 'this.form.submit()',
                ]);
            } else {
                $out .= '<label class="admin-sub d-flex align-items-center gap-1">' . Html::encode($field[0])
                    . Html::activeInput($field[1], $this->model, $attribute, ['class' => 'form-control form-control-sm'])
                    . '</label>';
            }
        }

        $sort = Yii::$app->request->get('sort');
        if (is_string($sort)) {
            $out .= Html::hiddenInput('sort', $sort);
        }
        $out .= '<button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>';
        if ($active) {
            $out .= Html::a('Clear', ['index'], ['class' => 'btn btn-sm btn-link text-decoration-none']);
        }

        return $out . Html::endForm();
    }
}
