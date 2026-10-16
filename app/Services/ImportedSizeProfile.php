<?php

namespace App\Services;

class ImportedSizeProfile
{
    public const ADULT = ['P', 'M', 'G', 'GG', '2XL', '3XL', '4XL'];

    public const KIDS = ['16', '18', '20', '22', '24', '26', '28'];

    public function parse(string $title): array
    {
        $text = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(['–', '—', '－', '~', '：'], ['-', '-', '-', '-', ':'], $text);
        $adult = [];
        $kids = [];
        $map = ['S' => 'P', 'M' => 'M', 'L' => 'G', 'XL' => 'GG', 'XXL' => '2XL', '2XL' => '2XL', 'XXXL' => '3XL', '3XL' => '3XL', 'XXXXL' => '4XL', '4XL' => '4XL'];
        $text = preg_replace_callback('/\b(XXXXL|XXXL|XXL|[234]XL|XL|S|M|L)\s*-\s*(XXXXL|XXXL|XXL|[234]XL|XL|S|M|L)\b/i', function ($m) use (&$adult, $map) {
            $start = array_search($map[strtoupper($m[1])], self::ADULT);
            $end = array_search($map[strtoupper($m[2])], self::ADULT);
            if ($end >= $start) {
                $adult = array_merge($adult, array_slice(self::ADULT, $start, $end - $start + 1));
            }

            return '';
        }, $text);
        $text = preg_replace_callback('/(?<!\d)(16\s*-\s*18\s*-\s*20\s*-\s*22\s*-\s*24\s*-\s*26\s*-\s*28|16\s*-\s*28)(?!\d)/', function () use (&$kids) {
            $kids = self::KIDS;

            return '';
        }, $text);
        $isKids = (bool) preg_match('/kids?|children|infantil/iu', $text) || $kids !== [];
        if ($isKids && $kids === []) {
            $kids = self::KIDS;
        }
        $text = preg_replace('/\b(?:sizes?|tamanhos?)\s*:?[\s,]*/iu', '', $text);

        return ['kids' => $isKids, 'mixed' => $kids !== [] && $adult !== [],
            'sizes' => array_values(array_unique(array_merge($adult, $kids))), 'text' => trim($text)];
    }
}
