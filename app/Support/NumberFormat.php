<?php

namespace App\Support;

class NumberFormat
{
    public static function clean(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (! is_numeric($value)) {
            return (string) $value;
        }

        $formatted = rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');

        return $formatted === '-0' ? '0' : $formatted;
    }
}
