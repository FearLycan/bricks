<?php

namespace backend\components;

use common\enums\SetOfferImportStatusEnum;
use common\models\SetOfferImport;
use yii\helpers\Html;

/**
 * Sidebar of the admin panel. A new page goes into one of the groups below.
 */
final class AdminNavigation
{
    /**
     * @return array<int, array|string> items of yii\bootstrap5\Nav; a string is a group heading
     */
    public static function items(string $controllerId, int $unreadMessages): array
    {
        $failedImports = (int)SetOfferImport::find()
            ->where(['status' => SetOfferImportStatusEnum::FAILED->value])
            ->count();
        $importUrl = ['/admin/set-offer-import/index'];
        if ($failedImports > 0) {
            $importUrl['SetOfferImportSearch[status]'] = SetOfferImportStatusEnum::FAILED->value;
        }

        // controller id => [label, icon, badge, url (default: the controller's index)]
        $groups = [
            ''        => [
                'dashboard' => ['Dashboard', 'speedometer2'],
            ],
            'Catalog' => [
                'set'         => ['Sets', 'list-ul'],
                'theme'       => ['Themes', 'collection'],
                'theme-group' => ['Theme groups', 'folder'],
                'tag'         => ['Tags', 'tags'],
            ],
            'Offers'  => [
                'store'            => ['Stores', 'shop'],
                'set-offer-import' => ['Import links', 'link-45deg', $failedImports, $importUrl],
                'click'            => ['Store clicks', 'cursor'],
            ],
            'People'  => [
                'user'    => ['Users', 'people'],
                'message' => ['Messages', 'envelope', $unreadMessages],
            ],
            'Site'    => [
                'traffic' => ['Traffic', 'graph-up'],
                'log'     => ['Logs', 'journal-text'],
                'console' => ['Activity', 'terminal'],
            ],
        ];

        $items = [];
        foreach ($groups as $heading => $pages) {
            if ($heading !== '') {
                $items[] = Html::tag('li', Html::encode($heading), ['class' => 'sidebar-heading']);
            }
            foreach ($pages as $id => $page) {
                [$label, $icon] = $page;
                $badge = $page[2] ?? 0;
                $items[] = [
                    'label'       => '<i class="bi bi-' . $icon . '"></i> ' . Html::encode($label)
                        . ($badge > 0 ? ' <span class="badge rounded-pill text-bg-danger ms-1">' . $badge . '</span>' : ''),
                    'linkOptions' => ['class' => 'nav-link text-white'],
                    'url'         => $page[3] ?? ['/admin/' . $id . '/index'],
                    'active'      => $controllerId === $id,
                ];
            }
        }

        return $items;
    }
}
