<?php

namespace frontend\controllers;

use common\components\brickset\BricksetMedia;
use common\components\ConsoleRunner;
use console\controllers\BricksetController;
use Throwable;
use Yii;
use yii\filters\VerbFilter;
use yii\helpers\FileHelper;
use yii\helpers\Json;
use yii\web\Controller;
use yii\web\Response;

/**
 * Receives Brickset data from `php yii brickset/push` run on another machine, for when the
 * server cannot reach brickset.com (Cloudflare 403 since 31.12.2026).
 *
 *   POST /api/brickset/needs   {sets: [{setID, number, additionalImageCount, instructionsCount}]}
 *                              -> {images: [setID], instructions: [setID]}
 *   POST /api/brickset/import  {sets: [getSets items], relay: {"getInstructions|123": {...}}}
 *                              -> {id} (background run of brickset/import-bundles)
 *   GET  /api/brickset/status?id=…  -> {status, log}
 *
 * Authorization: Bearer <params['brickset.pushToken']> (32+ characters; empty = API off, 404).
 */
final class BricksetPushController extends Controller
{
    public $enableCsrfValidation = false;

    public function behaviors(): array
    {
        return ['verbs' => ['class' => VerbFilter::class, 'actions' => ['needs' => ['POST'], 'import' => ['POST'], 'status' => ['GET']]]];
    }

    public function beforeAction($action): bool
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        Yii::$app->response->headers->set('X-Robots-Tag', 'noindex');
        $token = (string)(Yii::$app->params['brickset.pushToken'] ?? '');
        if (strlen($token) < 32) {
            Yii::$app->response->statusCode = 404;
            Yii::$app->response->data = ['error' => 'Not found.'];

            return false;
        }
        $given = (string)preg_replace('/^Bearer\s+/i', '', (string)Yii::$app->request->headers->get('Authorization', ''));
        if (!hash_equals($token, $given)) {
            Yii::warning('Brickset push: bad token from ' . Yii::$app->request->userIP, __METHOD__);
            Yii::$app->response->statusCode = 401;
            Yii::$app->response->data = ['error' => 'Unauthorized.'];

            return false;
        }

        return parent::beforeAction($action);
    }

    public function actionNeeds(): array
    {
        return BricksetMedia::needs((array)($this->body()['sets'] ?? []));
    }

    public function actionImport(): array
    {
        $body = $this->body();
        $sets = array_values(array_filter((array)($body['sets'] ?? []), static fn($s): bool => is_array($s) && isset($s['number'], $s['name'], $s['theme'])));
        if ($sets === []) {
            Yii::$app->response->statusCode = 400;

            return ['error' => 'No sets.'];
        }
        $dir = Yii::getAlias(BricksetController::BUNDLE_DIR);
        FileHelper::createDirectory($dir);
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
        file_put_contents($file, Json::encode(['sets' => $sets, 'relay' => (array)($body['relay'] ?? [])]));

        try {
            $id = (new ConsoleRunner())->start('brickset/import-bundles', [], 'push');
        } catch (Throwable $e) {
            // Already running: that run picks the new file up too (it globs the folder), or the next one will.
            Yii::warning('Brickset push: ' . $e->getMessage(), __METHOD__);

            return ['id' => null, 'queued' => basename($file), 'note' => $e->getMessage()];
        }
        Yii::info('Brickset push: ' . count($sets) . " sets, run {$id}", 'adminConsole');

        return ['id' => $id, 'sets' => count($sets)];
    }

    public function actionStatus(string $id): array
    {
        $run = (new ConsoleRunner())->status($id, 16384);
        if ($run === null) {
            Yii::$app->response->statusCode = 404;

            return ['error' => 'Unknown run.'];
        }

        return ['status' => $run['status'], 'exitCode' => $run['exitCode'] ?? null, 'log' => $run['log'] ?? ''];
    }

    private function body(): array
    {
        $raw = Yii::$app->request->getRawBody();
        try {
            $data = Json::decode($raw);
        } catch (Throwable) {
            $data = null;
        }

        return is_array($data) ? $data : [];
    }
}
