<?php

namespace console\controllers;

use common\components\brickset\BricksetDates;
use common\enums\image\KindEnum;
use common\enums\image\TypeEnum;
use common\enums\StatusEnum;
use common\models\Set;
use common\models\SetImage;
use common\models\SetInstruction;
use common\models\SetMinifig;
use common\models\SetPrice;
use common\models\SetTag;
use common\models\Theme;
use common\models\ThemeGroup;
use Throwable;
use Yii;
use yii\caching\CacheInterface;
use yii\console\Controller;
use yii\console\Exception;
use yii\console\ExitCode;
use yii\helpers\Json;
use yii\httpclient\Client;

/**
 * Brickset API v3. Keys have a daily call limit (100 getSets calls for a personal key), so:
 * the user hash is kept for 30 days, pages stop when a page is not full, additional images
 * and instructions are only fetched when Brickset's counts differ from ours, and after
 * "API limit exceeded" the sync pauses (LIMIT_PAUSE) instead of failing every run.
 *
 * @property-read string $userHash
 */
class BricksetController extends Controller
{
    private const PAGE_SIZE = 500;
    /** Hard stop: a sync never needs more pages than this (each page is one counted call). */
    private const MAX_PAGES = 5;
    private const HASH_TTL = 30 * 86400;
    private const LIMIT_PAUSE = 6 * 3600;
    private const LIMIT_KEY = 'brickset-limit-hit';

    /** Folder the push API drops bundles into, imported by actionImportBundles. */
    public const BUNDLE_DIR = '@console/runtime/brickset-bundles';

    public Client $client;
    public CacheInterface $cache;
    /**
     * Prefetched API answers ("method|setID" => response) when importing a pushed bundle:
     * sendRequest() answers from here and never calls Brickset.
     *
     * @var array<string, array>|null
     */
    private ?array $relay = null;

    public function __construct($id, $module, $config = [])
    {
        $this->client = new Client([
            'baseUrl'       => 'https://brickset.com/api/v3.asmx',
            // An honest User-Agent: Brickset sits behind Cloudflare, which rejects requests without one.
            'requestConfig' => [
                'options' => ['timeout' => 30],
                'headers' => ['User-Agent' => 'BrickAtlas/1.0 (+https://brickatlas.shop)'],
            ],
        ]);
        $this->cache = Yii::$app->cache;
        parent::__construct($id, $module, $config);
    }

    public function actionSyncSets(int $year = 2024): void
    {
        $page = 1;
        do {
            $response = $this->sendRequest('getSets', [
                'params' => Json::encode([
                    'year'         => $year,
                    'pageSize'     => self::PAGE_SIZE,
                    'pageNumber'   => $page++,
                    'extendedData' => 1,
                ]),
            ]);

            $sets = $response['sets'] ?? [];
            if ($sets) {
                $this->syncSets($sets);
            }
        } while (count($sets) >= self::PAGE_SIZE && $page <= self::MAX_PAGES && !$this->samePageAgain($sets));
    }

    public function actionSyncRecentlyUpdatedSets(): int
    {
        if ($this->limitPaused()) {
            return ExitCode::OK;
        }
        $updatedSince = (new \DateTimeImmutable('-2 days', new \DateTimeZone('UTC')))->format('Y-m-d');

        $page = 1;
        try {
            do {
                $response = $this->sendRequest('getSets', [
                    'params' => Json::encode([
                        'updatedSince' => $updatedSince,
                        'pageSize'     => self::PAGE_SIZE,
                        'pageNumber'   => $page++,
                        'extendedData' => 1,
                    ]),
                ]);

                $sets = $response['sets'] ?? [];
                if ($sets) {
                    $this->syncSets($sets);
                }
            } while (count($sets) >= self::PAGE_SIZE && $page <= self::MAX_PAGES && !$this->samePageAgain($sets));
        } catch (Exception $e) {
            if (self::isConnectionError($e)) {
                // Brickset down or slow: the next run (4 h) tries again, health/check notices days.
                $this->stdout($e->getMessage() . "\n");
                Yii::warning($e->getMessage(), __METHOD__);

                return ExitCode::OK;
            }
            if (!self::isLimitError($e)) {
                throw $e;
            }
            $this->pauseForLimit($e);
        }

        $controller = new ThemeController(Yii::$app->controller->id, Yii::$app);
        $controller->actionRecountSets();

        $controller = new TagController(Yii::$app->controller->id, Yii::$app);
        $controller->actionRecountSets();

        return ExitCode::OK;
    }

    /**
     * Run on a machine that can reach Brickset (e.g. your PC) when the server cannot:
     * fetches recently updated sets, asks the server which of them need additional images
     * or instructions, fetches those too, and sends everything to the server, which imports
     * it in the background (brickset/import-bundles). Needs locally: brickset.* params plus
     * brickset.pushUrl (default https://brickatlas.shop) and brickset.pushToken (the same
     * token as on the server). Uses the same API key and the same small number of calls as
     * the server sync.
     *
     *   php yii brickset/push            sets updated in the last 2 days
     *   php yii brickset/push --days=7
     *   php yii brickset/push --year=2027   a whole year, whatever changed
     */
    public int $days = 2;
    /** brickset/push: send every set of this year instead of the recently updated ones. */
    public ?int $year = null;

    public function options($actionID): array
    {
        return array_merge(parent::options($actionID), $actionID === 'push' ? ['days', 'year'] : []);
    }

    public function actionPush(): int
    {
        $base = rtrim((string)(Yii::$app->params['brickset.pushUrl'] ?? '') ?: 'https://brickatlas.shop', '/');
        $token = (string)(Yii::$app->params['brickset.pushToken'] ?? '');
        if (strlen($token) < 32) {
            $this->stderr("Set brickset.pushToken (32+ characters, same as on the server) in params-local.php.\n");

            return ExitCode::CONFIG;
        }
        $updatedSince = (new \DateTimeImmutable('-' . max(1, $this->days) . ' days', new \DateTimeZone('UTC')))->format('Y-m-d');
        $filter = $this->year !== null ? ['year' => $this->year] : ['updatedSince' => $updatedSince];

        $sets = [];
        $page = 1;
        do {
            $response = $this->sendRequest('getSets', ['params' => Json::encode($filter + [
                'pageSize'     => self::PAGE_SIZE,
                'pageNumber'   => $page++,
                'extendedData' => 1,
            ])]);
            $batch = $response['sets'] ?? [];
            $sets = array_merge($sets, $batch);
        } while (count($batch) >= self::PAGE_SIZE && $page <= self::MAX_PAGES && !$this->samePageAgain($batch));
        $this->stdout(count($sets) . ($this->year !== null ? " sets of {$this->year}\n" : " sets updated since {$updatedSince}\n"));
        $this->stdout(sprintf(
            "without a photo (hidden on the site): %d, release date taken from a preorder listing: %d\n",
            count(array_filter($sets, static fn(array $s): bool => empty($s['image']['imageURL']))),
            count(array_filter($sets, BricksetDates::isPreorderListing(...))),
        ));
        if ($sets === []) {
            return ExitCode::OK;
        }

        $server = new Client(['baseUrl' => $base, 'requestConfig' => [
            'format'  => Client::FORMAT_JSON,
            'options' => ['timeout' => 120],
            'headers' => ['Authorization' => 'Bearer ' . $token, 'User-Agent' => 'BrickAtlas-push/1.0'],
        ], 'responseConfig' => ['format' => Client::FORMAT_JSON]]);

        $needs = $server->post('api/brickset/needs', ['sets' => array_map(static fn(array $s): array => [
            'setID'                => $s['setID'] ?? null,
            'number'               => $s['number'] ?? null,
            'additionalImageCount' => $s['additionalImageCount'] ?? null,
            'instructionsCount'    => $s['instructionsCount'] ?? null,
        ], $sets)])->send();
        if (!$needs->isOk) {
            $this->stderr("Server (needs): HTTP {$needs->statusCode} " . mb_substr($needs->content, 0, 300) . "\n");

            return ExitCode::UNAVAILABLE;
        }
        $want = $needs->data;

        $relay = [];
        foreach ((array)($want['images'] ?? []) as $setID) {
            $relay['getAdditionalImages|' . (int)$setID] = $this->sendRequest('getAdditionalImages', ['setID' => (int)$setID]);
            usleep(300000);
        }
        foreach ((array)($want['instructions'] ?? []) as $setID) {
            $relay['getInstructions|' . (int)$setID] = $this->sendRequest('getInstructions', ['setID' => (int)$setID]);
            usleep(300000);
        }
        $this->stdout(sprintf("fetched images for %d and instructions for %d sets\n", count($want['images'] ?? []), count($want['instructions'] ?? [])));

        $import = $server->post('api/brickset/import', ['sets' => $sets, 'relay' => $relay])->send();
        if (!$import->isOk) {
            $this->stderr("Server (import): HTTP {$import->statusCode} " . mb_substr($import->content, 0, 300) . "\n");

            return ExitCode::UNAVAILABLE;
        }
        $id = (string)($import->data['id'] ?? '');
        if ($id === '') {
            $this->stdout('Uploaded and queued: ' . ($import->data['note'] ?? 'another import is running') . "\nThat run imports this bundle too. Progress: Activity in the admin panel.\n");

            return ExitCode::OK;
        }
        // About 4 s per set (minifigures come from Rebrickable, with pauses), so a year takes 15-20 minutes.
        $this->stdout("Uploaded. Import running on the server as {$id}");
        for ($i = 0; $i < 360; $i++) {
            sleep(5);
            $status = $server->get('api/brickset/status', ['id' => $id])->send();
            $state = $status->isOk ? (string)($status->data['status'] ?? '') : '';
            if ($state !== 'running') {
                $this->stdout("\n" . ($status->data['log'] ?? '') . "\nImport {$state}.\n");

                return $state === 'done' ? ExitCode::OK : ExitCode::SOFTWARE;
            }
            $this->stdout('.');
        }
        $this->stdout("\nStill running, check Activity in the admin panel.\n");

        return ExitCode::OK;
    }

    /** Imports bundles sent by brickset/push (started by the push API, also from the panel). */
    public function actionImportBundles(): int
    {
        $done = 0;
        // Look again after every bundle: one uploaded meanwhile cannot start a run of its own.
        while (($files = glob(Yii::getAlias(self::BUNDLE_DIR) . '/*.json') ?: []) !== []) {
            sort($files);
            $file = $files[0];
            $bundle = Json::decode((string)file_get_contents($file));
            $sets = (array)($bundle['sets'] ?? []);
            $this->stdout(basename($file) . ': ' . count($sets) . " sets\n");
            $this->relay = (array)($bundle['relay'] ?? []);
            try {
                $this->syncSets($sets);
            } finally {
                $this->relay = null;
                @unlink($file);
            }
            $done++;
            clearstatcache();
            if (is_file($file)) {
                $this->stderr("Cannot delete {$file}, stopping.\n");

                return ExitCode::IOERR;
            }
        }
        if ($done === 0) {
            $this->stdout("No bundles.\n");

            return ExitCode::OK;
        }
        (new ThemeController(Yii::$app->controller->id, Yii::$app))->actionRecountSets();
        (new TagController(Yii::$app->controller->id, Yii::$app))->actionRecountSets();

        return ExitCode::OK;
    }

    /**
     * Calls per day for our key over the last 30 days (getKeyUsageStats does not count
     * against the limit and needs no login).
     */
    public function actionUsage(): int
    {
        $response = $this->send('getKeyUsageStats', ['apiKey' => Yii::$app->params['brickset.apiKey']], 'POST');
        $data = $response->isOk ? $response->getData() : [];
        if (($data['status'] ?? '') !== 'success') {
            $this->stderr('Brickset: ' . $response->getContent() . "\n");

            return ExitCode::UNAVAILABLE;
        }
        foreach ((array)($data['apiKeyUsage'] ?? []) as $row) {
            $this->stdout(sprintf("%s  %d\n", substr((string)($row['dateStamp'] ?? '?'), 0, 10), (int)($row['count'] ?? 0)));
        }
        $paused = $this->cache->get(self::LIMIT_KEY);
        if ($paused) {
            $this->stdout('Sync paused after "API limit exceeded" until ' . date('Y-m-d H:i', (int)$paused) . "\n");
        }

        return ExitCode::OK;
    }

    /**
     * Since 19.11.2026 the key used up its 100 daily calls although a run needs 1-2: a page
     * that repeats the previous one means Brickset ignored pageNumber, so stop there.
     */
    private function samePageAgain(array $sets): bool
    {
        static $previous = null;
        $signature = ($sets[0]['setID'] ?? '') . '|' . (end($sets)['setID'] ?? '');
        $repeat = $signature === $previous;
        $previous = $signature;
        if ($repeat) {
            Yii::warning('Brickset returned the same getSets page twice, stopping pagination.', __METHOD__);
        }

        return $repeat;
    }

    private function limitPaused(): bool
    {
        $until = (int)$this->cache->get(self::LIMIT_KEY);
        if ($until > time()) {
            $this->stdout('Brickset limit was hit, sync paused until ' . date('Y-m-d H:i', $until) . "\n");

            return true;
        }

        return false;
    }

    private static function isLimitError(Throwable $e): bool
    {
        return stripos($e->getMessage(), 'limit exceeded') !== false;
    }

    /** A warning, not an error: health/check reports stale sets if this lasts for days. */
    private function pauseForLimit(Throwable $e): void
    {
        $until = time() + self::LIMIT_PAUSE;
        $this->cache->set(self::LIMIT_KEY, $until, self::LIMIT_PAUSE);
        $this->stdout("Brickset API limit exceeded, pausing sync until " . date('Y-m-d H:i', $until) . "\n");
        Yii::warning('Brickset API limit exceeded, sync paused until ' . date('Y-m-d H:i', $until) . ': ' . $e->getMessage(), __METHOD__);
    }

    private function syncSets(array $sets): void
    {
        foreach ($sets as $set) {
            try {
                $this->syncSingleSet($set);
            } catch (Throwable $e) {
                if (self::isLimitError($e)) {
                    throw $e;
                }
                $setLabel = ($set['number'] ?? '?') . ' ' . ($set['name'] ?? '');
                echo "ERROR syncing set {$setLabel}: {$e->getMessage()}\n";
                Yii::error("BricksetController::syncSets failed for {$setLabel}: {$e->getMessage()}\n{$e->getTraceAsString()}", __METHOD__);
            }

            if ($this->relay === null) {
                sleep(1);
            }
        }
    }

    private function syncSingleSet(array $set): void
    {
        $themeGroup = null;
        $subTheme = null;

        echo $set['name'] . "\n";

        $legoSet = Set::find()->where([
            'number' => $set['number'],
        ])->one();

        if (!$legoSet) {
            $legoSet = new Set();
        }

        if (isset($set['themeGroup'])) {
            $themeGroup = ThemeGroup::getOrCreate($set['themeGroup']);
        }

        $theme = Theme::getOrCreate($set['theme'], $themeGroup ?? null);

        if (isset($set['subtheme'])) {
            $subTheme = Theme::getOrCreateSub($set['subtheme'], $theme);
        }

        $legoSet->name = $set['name'];
        $legoSet->theme_id = $theme->id;
        $legoSet->subtheme_id = $subTheme->id ?? null;
        $legoSet->number = $set['number'];
        $legoSet->number_variant = $set['numberVariant'] ?? 0;
        $legoSet->year = $set['year'];
        $legoSet->released = isset($set['released']) ? (int)$set['released'] : 0;
        $legoSet->pieces = $set['pieces'] ?? 0;
        $legoSet->minifigures = $set['minifigs'] ?? 0;
        $legoSet->brickset_url = $set['bricksetURL'];
        $legoSet->brickset_id = isset($set['setID']) && is_numeric($set['setID']) ? (int)$set['setID'] : $legoSet->brickset_id;
        $legoSet->availability = $set['availability'] ?? null;
        $legoSet->description = null;
        if (isset($set['extendedData']['description']) && is_string($set['extendedData']['description'])) {
            $legoSet->description = $set['extendedData']['description'];
        }

        $legoSet->dimensions = null;
        if (isset($set['modelDimensions']) && is_array($set['modelDimensions'])) {
            $legoSet->dimensions = Json::encode($set['modelDimensions']);
        }

        $legoSet->price = null;
        if (isset($set['LEGOCom']['US']['retailPrice']) && is_numeric($set['LEGOCom']['US']['retailPrice'])) {
            $legoSet->price = (int)round(((float)$set['LEGOCom']['US']['retailPrice']) * 100);
        }

        $legoSet->launch_date = BricksetDates::launchDate($set);
        $legoSet->exit_date = BricksetDates::parse($set['exitDate'] ?? null);

        $legoSet->age = $set['ageRange']['min'] ?? 0;
        $legoSet->rating = $set['rating'] ?? 0;
        if (!$legoSet->save()) {
            echo "  warn: save failed: " . Json::encode($legoSet->getErrors()) . "\n";
            return;
        }
        $legoSet->refresh();

        $this->safeStep("LEGOCom prices for {$legoSet->number}", function () use ($legoSet, $set) {
            if (isset($set['LEGOCom']) && is_array($set['LEGOCom'])) {
                SetPrice::syncLegoComPrices($legoSet, $set['LEGOCom']);
            }
        });

        $this->safeStep("tags for {$legoSet->number}", function () use ($legoSet, $set) {
            SetTag::syncBySetAndNames($legoSet, isset($set['extendedData']['tags']) && is_array($set['extendedData']['tags']) ? $set['extendedData']['tags'] : []);
        });

        $this->safeStep("main image for {$legoSet->number}", function () use ($legoSet, $set) {
            if (isset($set['image']['imageURL']) && $set['image']['imageURL']) {
                SetImage::getOrCreate($legoSet, TypeEnum::IMAGE, KindEnum::MAIN, $set['image']['imageURL']);
            }
        });

        $this->safeStep("additional images for {$legoSet->number}", function () use ($legoSet, $set) {
            // getSets says how many extra images Brickset has; only ask for them when that differs.
            $remote = isset($set['additionalImageCount']) ? (int)$set['additionalImageCount'] : null;
            if ($remote === 0) {
                return;
            }
            if ($remote !== null && $remote <= (int)SetImage::find()->where(['set_id' => $legoSet->id, 'kind' => KindEnum::ADDITIONAL->value])->count()) {
                return;
            }
            $this->syncImages((int)$set['setID'], $legoSet);
        });

        if ($legoSet->getMainImage() === null) {
            $legoSet->updateAttributes(['status' => StatusEnum::INACTIVE->value]);
        } else {
            if ((int)$legoSet->status !== StatusEnum::ACTIVE->value) {
                $legoSet->rebuildSlug();
            }
            $legoSet->updateAttributes(['status' => StatusEnum::ACTIVE->value]);
        }

        if ($legoSet->isActive()) {
            $this->safeStep("minifigs for {$legoSet->number}", function () use ($legoSet, $set) {
                $controller = new RebrickableController(Yii::$app->controller->id, Yii::$app);
                $controller->actionSyncMinifigs($set['number']);

                $actualCount = (int)SetMinifig::find()->where(['set_id' => $legoSet->id])->count();
                if ($actualCount !== (int)$legoSet->minifigures) {
                    $legoSet->updateAttributes(['minifigures' => $actualCount]);
                }
            });

            $this->safeStep("instructions for {$legoSet->number}", function () use ($legoSet, $set) {
                $remote = isset($set['instructionsCount']) ? (int)$set['instructionsCount'] : null;
                if ($remote !== null && $remote === (int)SetInstruction::find()->where(['set_id' => $legoSet->id])->count()) {
                    return;
                }
                $this->syncInstructionsFor($legoSet);
            });
        }
    }

    private function safeStep(string $label, callable $callback): void
    {
        try {
            $callback();
        } catch (RelayMissing) {
            return; // importing a bundle that did not need this data
        } catch (Throwable $e) {
            if (self::isLimitError($e)) {
                throw $e;
            }
            echo "  warn: {$label} failed: {$e->getMessage()}\n";
            Yii::error("BricksetController step '{$label}' failed: {$e->getMessage()}\n{$e->getTraceAsString()}", __METHOD__);
        }
    }

    private function syncImages(int $setID, Set $legoSet): void
    {
        $response = $this->sendRequest('getAdditionalImages', ['setID' => $setID]);
        $images = $response['additionalImages'] ?? [];

        foreach ($images as $key => $image) {
            if (isset($image['imageURL']) && $image['imageURL']) {
                SetImage::getOrCreate($legoSet, TypeEnum::IMAGE, KindEnum::ADDITIONAL, $image['imageURL']);
            }
        }
    }

    public function actionSyncInstructions(?string $setNumber = null): void
    {
        $query = Set::find()->andWhere(['not', ['brickset_id' => null]]);

        if ($setNumber !== null) {
            $query->andWhere(['number' => $setNumber]);
        }

        /** @var Set $set */
        foreach ($query->each() as $set) {
            echo $set->name . " sync instructions \n";
            try {
                $this->syncInstructionsFor($set);
            } catch (Throwable $e) {
                echo "  warn: instructions for {$set->number} failed: {$e->getMessage()}\n";
                Yii::error("actionSyncInstructions failed for {$set->number}: {$e->getMessage()}", __METHOD__);
            }
            sleep(1);
        }
    }

    private function syncInstructionsFor(Set $set): void
    {
        if ($set->brickset_id === null) {
            return;
        }

        $response = $this->sendRequest('getInstructions', ['setID' => $set->brickset_id]);
        $instructions = $response['instructions'] ?? [];

        SetInstruction::syncBySet($set, is_array($instructions) ? $instructions : []);
    }

    public function actionSyncThemes(): void
    {
        $response = $this->sendRequest('getThemes', []);
        $themes = $response['themes'] ?? [];

        foreach ($themes as $theme) {
            $legoTheme = Theme::findOne(['name' => $theme['theme']]);

            if (!$legoTheme) {
                $legoTheme = new Theme();
            }

            $legoTheme->name = $theme['theme'];
            $legoTheme->sets_count = (int)($theme['setCount'] ?? 0);
            $legoTheme->year_to = (int)($theme['yearTo'] ?? 0);
            $legoTheme->year_from = (int)($theme['yearFrom'] ?? 0);
            $legoTheme->save();
        }
    }

    /**
     * POST, so the key, hash and password travel in the body and never end up in a URL
     * (an exception message with the URL used to put them in the log table and error mails).
     */
    private function sendRequest(string $url, array $data = [], string $method = 'POST'): array
    {
        if ($this->relay !== null) {
            $key = $url . '|' . (int)($data['setID'] ?? 0);
            if (isset($this->relay[$key]) && is_array($this->relay[$key])) {
                return $this->relay[$key];
            }
            throw new RelayMissing("{$url}: not in the pushed bundle");
        }
        $data = array_merge($data, ['userHash' => $this->getUserHash(), 'apiKey' => Yii::$app->params['brickset.apiKey']]);

        $response = $this->send($url, $data, $method);

        if ($response->isOk) {
            $data = $response->getData();
            if (is_array($data) && ($data['status'] ?? '') !== 'error') {
                return $data;
            }
        }

        if (stripos($response->getContent(), 'hash') !== false) {
            $this->cache->delete('brickset-user-hash'); // log in again next time
        }

        throw new Exception("There was problem with brickset action {$url}: {$response->getContent()}");
    }

    private function getUserHash(): string
    {
        return $this->cache->getOrSet('brickset-user-hash', function () {
            $response = $this->send('login', [
                'apiKey'   => Yii::$app->params['brickset.apiKey'],
                'username' => Yii::$app->params['brickset.username'],
                'password' => Yii::$app->params['brickset.password'],
            ], 'POST');

            if ($response->isOk && isset($response->getData()['hash'])) {
                return $response->getData()['hash'];
            }

            throw new Exception("There was problem with brickset login: {$response->getContent()}");
        }, self::HASH_TTL);
    }

    /** Sends the request; a network failure becomes an exception without the URL or the data. */
    private function send(string $url, array $data, string $method): \yii\httpclient\Response
    {
        try {
            return $this->client->createRequest()->setUrl($url)->setData($data)->setMethod($method)->send();
        } catch (\yii\httpclient\Exception $e) {
            throw new Exception("Brickset {$url}: connection failed (" . self::stripUrls($e->getMessage()) . ')');
        }
    }

    private static function stripUrls(string $message): string
    {
        return trim((string)preg_replace('~https?://\S+~i', '[url]', $message));
    }

    private static function isConnectionError(Throwable $e): bool
    {
        return str_contains($e->getMessage(), 'connection failed');
    }
}

/** Thrown in relay mode when a pushed bundle has no answer for a call (data not needed). */
final class RelayMissing extends Exception
{
}
