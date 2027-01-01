<?php

namespace backend\components\grid;

use yii\helpers\Html;

/**
 * Row buttons, the same on every list. Extra ones: $buttons with {@see link()} or {@see post()}.
 */
class ActionColumn extends \yii\grid\ActionColumn
{
    public $contentOptions = ['class' => 'text-end text-nowrap admin-actions'];

    protected function initDefaultButtons()
    {
        $this->buttons += [
            'view'   => static fn(string $url): string => self::link('eye', 'View', $url),
            'update' => static fn(string $url): string => self::link('pencil', 'Edit', $url),
            'delete' => static fn(string $url): string => self::post('trash', 'Delete', $url, 'Delete this item?', 'admin-action-danger'),
        ];
    }

    public static function link(string $icon, string $title, string $url): string
    {
        return Html::a('<i class="bi bi-' . $icon . '"></i>', $url, ['class' => 'admin-action', 'title' => $title, 'aria-label' => $title]);
    }

    public static function post(string $icon, string $title, string|array $url, ?string $confirm = null, string $class = '', array $fields = []): string
    {
        $form = Html::beginForm($url, 'post', ['class' => 'd-inline']);
        foreach ($fields as $name => $value) {
            $form .= Html::hiddenInput($name, $value);
        }

        return $form . Html::submitButton('<i class="bi bi-' . $icon . '"></i>', [
            'class'        => trim('admin-action ' . $class),
            'title'        => $title,
            'aria-label'   => $title,
            'data-confirm' => $confirm,
        ]) . Html::endForm();
    }
}
