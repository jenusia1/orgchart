<?php

namespace App\Http\Helpers;

class PriceHelper
{
    public static function format($price, $withSpace = true, $format = 'text'): string
    {
        if ($price === null || $price === '') {
            return '';
        }

        $space = $withSpace ? ' ' : '';
        $formatted = number_format((float)$price, 0, '.', ' ');

        $symbol = match($format) {
            'symbol' => '₽',
            'text' => 'руб.',
            'short' => 'р.',
            default => '₽',
        };

        return $formatted . $space . $symbol;
    }
}
