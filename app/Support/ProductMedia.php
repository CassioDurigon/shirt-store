<?php

namespace App\Support;

class ProductMedia
{
    public static function isVideo(string $url): bool
    {
        return (bool) preg_match('/\.(mp4|webm|ogv)$/i', parse_url($url, PHP_URL_PATH) ?: '');
    }
}
