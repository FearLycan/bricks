<?php

namespace frontend\components;

/** Names and intros of the collection pages (data: common\components\SetCollections). */
final class CollectionPage
{
    public static function name(string $key): string
    {
        return match ($key) {
            'winter-village'    => T::tr('Winter Village'),
            'modular-buildings' => T::tr('Modular Buildings'),
            default             => $key,
        };
    }

    public static function intro(string $key): string
    {
        return match ($key) {
            'winter-village'    => T::tr('Christmas buildings and trains that share the same scale and style. LEGO has added one set every year since 2009.'),
            'modular-buildings' => T::tr('Town houses that connect into one street. The first, Cafe Corner, came out in 2007, and new ones usually arrive at the start of the year.'),
            default             => '',
        };
    }
}
