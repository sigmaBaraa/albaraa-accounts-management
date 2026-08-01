<?php

namespace App\Support;

class Money
{
    public static function format(int|string|null $amount): string
    {
        return number_format((int) $amount).' ريال';
    }
}
