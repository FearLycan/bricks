<?php

namespace common\components;

use common\models\Set;
use common\models\SetImage;

/**
 * Photos of a set in gallery order, each with its kind. The kind comes from the file name
 * LEGO gives the photo (…_Lifestyle_…, …_boxprod_…, …Dim_…); anything unknown counts as
 * a photo of the set itself.
 */
final class SetGallery
{
    public const PRODUCT = 'product';
    public const LIFESTYLE = 'lifestyle';
    public const BOX = 'box';
    public const SIZE = 'size';

    /** Order of the groups in the "show all" view. */
    public const GROUPS = [self::PRODUCT, self::LIFESTYLE, self::BOX, self::SIZE];

    public static function group(string $url): string
    {
        $file = strtolower(basename((string)parse_url($url, PHP_URL_PATH)));

        return match (true) {
            (bool)preg_match('/lifestyle|_envr|pr_photos/', $file)       => self::LIFESTYLE,
            (bool)preg_match('/(^|[_-])box(prod|\d|[_.-])/', $file)      => self::BOX,
            (bool)preg_match('/(build|[_-])dim(ensions?)?[_.-]/', $file) => self::SIZE,
            default                                                      => self::PRODUCT,
        };
    }

    /**
     * Main photo first, then one photo of each kind (so the first thumbnails are not all
     * alike), then the rest as stored.
     *
     * @return array<int, array{url:string, thumb:string, group:string}>
     */
    public static function items(Set $set): array
    {
        $main = $set->getDisplayMainImage();
        $rest = [];
        foreach ($set->images as $image) {
            if ($main === null || $image->id !== $main->id) {
                $rest[] = self::item($image);
            }
        }

        $lead = [];
        foreach (self::GROUPS as $group) {
            foreach ($rest as $key => $item) {
                if ($item['group'] === $group) {
                    $lead[] = $item;
                    unset($rest[$key]);
                    break;
                }
            }
        }

        return array_merge($main !== null ? [['group' => self::PRODUCT] + self::item($main)] : [], $lead, array_values($rest));
    }

    /**
     * @return array{url:string, thumb:string, group:string}
     */
    private static function item(SetImage $image): array
    {
        return ['url' => (string)$image->url, 'thumb' => $image->getThumbUrl(), 'group' => self::group((string)$image->url)];
    }
}
