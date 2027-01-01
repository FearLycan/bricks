<?php

namespace backend\components\grid;

use yii\bootstrap5\LinkPager;

/**
 * The one list table of the admin panel. Filters go above it in {@see FilterBar}.
 */
class GridView extends \yii\grid\GridView
{
    public $tableOptions = ['class' => 'table align-middle admin-table'];
    public $layout = "<div class=\"table-responsive\">{items}</div>\n<div class=\"admin-table-footer\">{summary}{pager}</div>";
    public $summaryOptions = ['class' => 'admin-sub'];
    public $pager = ['class' => LinkPager::class, 'options' => ['class' => 'ms-auto'], 'listOptions' => ['class' => 'pagination pagination-sm mb-0']];
    public $emptyText = 'Nothing found.';
    public $emptyTextOptions = ['class' => 'admin-sub'];
}
