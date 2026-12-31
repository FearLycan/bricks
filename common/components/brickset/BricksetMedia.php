<?php

namespace common\components\brickset;

use common\enums\image\KindEnum;
use common\models\Set;
use common\models\SetImage;
use common\models\SetInstruction;

/**
 * Which sets from a getSets answer need getAdditionalImages / getInstructions, by comparing
 * Brickset's counts with ours. Same rule as BricksetController::syncSingleSet uses for its
 * own calls, shared with the push API (frontend\controllers\BricksetPushController).
 */
final class BricksetMedia
{
    /**
     * @param array<int, array<string, mixed>> $sets getSets items
     * @return array{images: int[], instructions: int[]} Brickset setIDs
     */
    public static function needs(array $sets): array
    {
        $byNumber = [];
        foreach ($sets as $set) {
            if (isset($set['number'], $set['setID']) && is_numeric($set['setID'])) {
                $byNumber[(string)$set['number']] = $set;
            }
        }
        if ($byNumber === []) {
            return ['images' => [], 'instructions' => []];
        }

        $local = Set::find()->select(['id', 'number'])->where(['number' => array_keys($byNumber)])->indexBy('number')->column();
        $ids = array_map('intval', array_values($local));
        $imageCounts = $ids === [] ? [] : SetImage::find()->select(['n' => 'COUNT(*)', 'set_id'])
            ->where(['set_id' => $ids, 'kind' => KindEnum::ADDITIONAL->value])->groupBy('set_id')->indexBy('set_id')->column();
        $instructionCounts = $ids === [] ? [] : SetInstruction::find()->select(['n' => 'COUNT(*)', 'set_id'])
            ->where(['set_id' => $ids])->groupBy('set_id')->indexBy('set_id')->column();

        $images = $instructions = [];
        foreach ($byNumber as $number => $set) {
            $setId = isset($local[$number]) ? (int)$local[$number] : null;
            $remoteImages = isset($set['additionalImageCount']) ? (int)$set['additionalImageCount'] : null;
            if ($remoteImages !== 0 && ($remoteImages === null || $setId === null || $remoteImages > (int)($imageCounts[$setId] ?? 0))) {
                $images[] = (int)$set['setID'];
            }
            $remoteInstructions = isset($set['instructionsCount']) ? (int)$set['instructionsCount'] : null;
            if ($remoteInstructions === null || $remoteInstructions !== ($setId === null ? 0 : (int)($instructionCounts[$setId] ?? 0))) {
                $instructions[] = (int)$set['setID'];
            }
        }

        return ['images' => $images, 'instructions' => $instructions];
    }
}
