<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/** Buang karakter kosong (NUL) dan huruf yang rusak, karena database dan pemeriksa tanggal menolaknya. */
class TeksBersih extends TransformsRequest
{
    protected function transform($key, $value)
    {
        return is_string($value) ? str_replace("\0", '', mb_scrub($value, 'UTF-8')) : $value;
    }
}
