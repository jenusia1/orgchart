<?php

namespace App\Http\Helpers;

use Carbon\Carbon;

class DateHelper
{
    public static function format($date, $format = 'd F Y'): string
    {
        if (!$date) return '';
        return Carbon::parse($date)->locale('ru')->translatedFormat($format);
    }

    public static function formatShort($date): string
    {
        return self::format($date, 'd.m.Y');
    }
}
