<?php

namespace frontend\components;

use common\components\LargestSets;
use common\models\Set;
use yii\helpers\Html;

/** Texts, prices and labels of the monthly release pages (data: common\components\ReleaseCalendar). */
final class ReleasePage
{
    /** "January 2027"; month names are lower case in Polish, French, Spanish and Italian. */
    public static function monthName(string $month, bool $capital = false): string
    {
        $name = SetInsights::formatMonth($month . '-01');

        return $capital ? mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1) : $name;
    }

    public static function isEuro(): bool
    {
        return Set::showsEuroPrices();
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

    /** Label for LargestSets::state(): in stores (until when), retired, not out yet. Styles in largest.css. */
    public static function state(Set $set, string $state, string $unknown = '–'): string
    {
        [$label, $modifier, $note] = match ($state) {
            LargestSets::ON_SALE  => [T::tr('In stores'), 'on', $set->exit_date ? T::tr('until {date}', ['date' => date('m.Y', strtotime((string)$set->exit_date))]) : null],
            LargestSets::RETIRED  => [T::tr('Retired {year}', ['year' => substr((string)$set->exit_date, 0, 4)]), 'off', null],
            LargestSets::UPCOMING => [T::tr('From {date}', ['date' => date('d.m.Y', strtotime((string)$set->launch_date))]), 'soon', null],
            default               => [$unknown, 'off', null],
        };
        if ($label === '–') {
            return $label;
        }

        return Html::tag('span', Html::encode($label), ['class' => 'largest-state largest-state--' . $modifier])
            . ($note !== null ? ' ' . Html::tag('small', Html::encode($note), ['class' => 'largest-until']) : '');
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
