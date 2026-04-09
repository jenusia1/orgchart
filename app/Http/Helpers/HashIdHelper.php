<?php

namespace App\Http\Helpers;

use Hashids\Hashids;
use function abort;

class HashIdHelper
{
    private static $hashids;

    private static function getInstance()
    {
        if (!self::$hashids) {
            self::$hashids = new Hashids(
                config('app.key'),
                8,
                'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890'
            );
        }
        return self::$hashids;
    }

    public static function encode($id = null)
    {
        return $id ? self::getInstance()->encode($id) : $id;
    }

    public static function decode($hash)
    {
        $decoded = self::getInstance()->decode($hash);
        return $decoded[0] ?? null;
    }

    public static function decodeAndValidate($hash, $message = 'Invalid id')
    {
        if (!$id = self::decode($hash)) abort(404, $message);
        return $id;
    }
}
