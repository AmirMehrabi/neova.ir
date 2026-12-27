<?php

namespace App\Support;

class Persian
{
    public static function key(?string $s): string
    {
        return preg_replace('/[\s\x{200c}\x{064b}-\x{065f}\x{0670}ـ]+/u', '', strtr(mb_strtolower($s ?? ''), array_combine(mb_str_split('يىك۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), mb_str_split('ییک01234567890123456789'))));
    }

    public static function num(mixed $n): string
    {
        return strtr((string) $n, array_combine(range(0, 9), mb_str_split('۰۱۲۳۴۵۶۷۸۹')));
    }
}
