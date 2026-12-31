<?php

if (! function_exists('rupiah')) {
    function rupiah(int|float|null $value): string
    {
        return 'Rp'.number_format((int) $value, 0, ',', '.');
    }
}

if (! function_exists('short_date')) {
    function short_date($value): string
    {
        return $value ? $value->timezone(config('app.timezone'))->format('d M Y, H:i') : '-';
    }
}
