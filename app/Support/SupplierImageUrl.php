<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;

class SupplierImageUrl
{
    public static function originals(array $urls): array
    {
        $images = [];
        $scores = [];
        foreach ($urls as $url) {
            $key = self::valid($url) && preg_match('~/[a-f0-9]{8,}/[^/]+$~i', $url) ? dirname($url) : $url;
            $filename = strtolower(pathinfo($url, PATHINFO_FILENAME));
            $score = self::valid($url) ? (['square' => 0, 'small' => 1, 'medium' => 2, 'big' => 3][$filename] ?? 4) : 4;
            if (! isset($scores[$key]) || $score > $scores[$key]) {
                $images[$key] = $url;
                $scores[$key] = $score;
            }
        }

        return array_values($images);
    }

    public static function valid(string $url): bool
    {
        return (bool) preg_match('~^https://photo\.yupoo\.com/[a-z0-9_-]+/[a-z0-9/_.-]+$~iD', $url);
    }

    public static function display(string $url): string
    {
        return self::valid($url) ? URL::signedRoute('supplier.image', ['url' => $url], absolute: false) : $url;
    }
}
