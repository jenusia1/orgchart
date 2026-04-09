<?php

use App\Http\Helpers\DateHelper;
use App\Http\Helpers\PriceHelper;

if (!function_exists('price')) {
    function price($price, $withSpace = true)
    {
        return PriceHelper::format($price, $withSpace);
    }
}

if (!function_exists('date_ru')) {
    function date_ru($date, $format = 'd F Y')
    {
        return DateHelper::format($date, $format);
    }
}

if (!function_exists('date_short')) {
    function date_short($date)
    {
        return DateHelper::format($date, 'd.m.Y');
    }
}
