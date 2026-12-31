<?php

namespace frontend\components;

use common\models\Set;
use Yii;
use yii\helpers\Html;

/** Texts, prices and labels of the monthly release pages (data: common\components\ReleaseCalendar). */
final class ReleasePage
{
    /** Languages whose readers see LEGO.com Germany prices in euros; the others get US dollars. */
    private const EURO_LANGUAGES = ['pl', 'de', 'fr', 'es', 'it'];

    /** "January 2027"; month names are lower case in Polish, French, Spanish and Italian. */
    public static function monthName(string $month, bool $capital = false): string
    {
        $name = SetInsights::formatMonth($month . '-01');

        return $capital ? mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1) : $name;
    }

    public static function isEuro(): bool
    {
        return in_array(strtolower(substr((string)Yii::$app->language, 0, 2)), self::EURO_LANGUAGES, true);
    }

    /** One currency for the whole page: a set without a price in it shows none. */
    public static function price(Set $set): ?string
    {
        if (!self::isEuro()) {
            return $set->price > 0 ? Set::formatAmountFromCents((int)$set->price, 'USD') : null;
        }
        foreach ($set->setPrices as $price) {
            if (strtoupper((string)$price->country_code) === 'DE' && (int)$price->retail_price_cents > 0) {
                return Set::formatAmountFromCents((int)$price->retail_price_cents, 'EUR');
            }
        }

        return null;
    }

    public static function availability(?string $availability): string
    {
        [$label, $modifier] = match (trim((string)$availability)) {
            'Retail'                => [T::tr('Widely available'), 'wide'],
            'Retail - limited'      => [T::tr('Limited availability'), 'limited'],
            'LEGO exclusive'        => [T::tr('LEGO exclusive'), 'exclusive'],
            AvailabilityBadge::GWP  => [T::tr('Free gift'), 'gwp'],
            '', '{Not specified}'   => ['–', null],
            default                 => [trim((string)$availability), 'wide'],
        };

        return $modifier === null ? $label : Html::tag('span', Html::encode($label), ['class' => 'release-label release-label--' . $modifier]);
    }

    /** "42243-8" for numbered variants, plain number otherwise. */
    public static function number(Set $set): string
    {
        return $set->number . ((int)$set->number_variant > 1 ? '-' . (int)$set->number_variant : '');
    }

    /**
     * Optional hand-written intro, shown above the generated summary.
     *
     * @return string[] paragraphs
     */
    public static function intro(string $month): array
    {
        return match ($month) {
            '2027-01' => [
                T::tr('City gets the most this month. Next to the usual police cars and recycling trucks there are four sets with Formula 1 cars, including a transporter with three of them. Technic adds a Ferrari F80, and the Icons clock tower will be sold only by LEGO.'),
                T::tr('Adult fans also get a poster of "A New Hope" and Van Gogh\'s almond blossom. For younger builders there are new Ninjago and Super Mario sets, and Harry Potter goes back to the first year at Hogwarts.'),
            ],
            default => [],
        };
    }
}
