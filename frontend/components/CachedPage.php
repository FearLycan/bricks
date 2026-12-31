<?php

namespace frontend\components;

use frontend\assets\AppAsset;
use Yii;
use yii\web\Controller;
use yii\web\View;

/**
 * Renders a page body once and serves the finished HTML from the cache, inside a fresh layout
 * (menu, user, tokens). For long lists that look the same to everyone: the page must not depend
 * on the signed-in user or the query string.
 *
 * Kept with the HTML: title, $this->params and registerJs() blocks set by the view. CSS files
 * are passed in, because Yii turns them into asset bundles that cannot be stored.
 */
final class CachedPage
{
    public const TTL = 1800;

    /**
     * @param array<int, string|int|null> $key    what the page shows, e.g. [2027]
     * @param string[]                    $css    files in web/css the view registers
     * @param callable                    $params fn(): array of view params, only called on a miss
     */
    public static function render(Controller $controller, string $viewName, array $key, array $css, callable $params): string
    {
        $view = $controller->getView();
        $cache = Yii::$app->cache;
        $cacheKey = ['cached-page', $viewName, $key, Yii::$app->language, Yii::$app->request->getHostInfo()];
        // In the value, not in the key: a new day or a deployed view replaces the entry instead of adding files.
        $version = [date('Y-m-d'), (int)@filemtime($controller->getViewPath() . '/' . $viewName . '.php')];

        $page = $cache->get($cacheKey);
        if (!is_array($page) || $page['version'] !== $version) {
            $jsBefore = $view->js;
            $content = $controller->renderPartial($viewName, $params());
            $page = [
                'version' => $version,
                'content' => $content,
                'title'   => $view->title,
                'params'  => $view->params,
                'js'      => array_map(
                    static fn(array $blocks, int $position): array => array_diff_key($blocks, $jsBefore[$position] ?? []),
                    $view->js,
                    array_keys($view->js),
                ),
                'positions' => array_keys($view->js),
            ];
            $cache->set($cacheKey, $page, self::TTL);
        } else {
            self::restore($view, $page, $css);
        }

        return $controller->renderContent($page['content']);
    }

    /** @param array<string, mixed> $page */
    private static function restore(View $view, array $page, array $css): void
    {
        $view->title = $page['title'];
        $view->params = array_merge($view->params, $page['params']);
        foreach ($css as $file) {
            $view->registerCssFile('@web/css/' . $file, ['depends' => [AppAsset::class]]);
        }
        foreach ($page['positions'] as $i => $position) {
            foreach ($page['js'][$i] as $key => $js) {
                $view->registerJs($js, $position, $key);
            }
        }
    }
}
