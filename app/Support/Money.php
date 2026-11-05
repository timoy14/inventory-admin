<?php

namespace App\Support;

class Money
{
    /** Two-decimal string with '.' separator and no thousands separator. */
    public static function decimal(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
