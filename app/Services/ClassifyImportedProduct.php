<?php

namespace App\Services;

class ClassifyImportedProduct
{
    public function classify(string $title): ?array
    {
        $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $profile = (new ImportedSizeProfile)->parse($title);
        if ($profile['mixed']) {
            return null;
        }
        if (preg_match('/\b(casual|casuals|lifestyle|lifestyler|tee|travel|cycling|warm.up|crop|boxy|oversize|plolo|polo|track|training|calentamiento)\b/iu', $title)) {
            return null;
        }
        if (preg_match('/\bshort\b(?!\s+sleeves?\b)/iu', $title)) {
            return null;
        }
        if (preg_match('/\b(patch|font|olimpic|olympic|beach|swim|compression|tracksuits)\b/iu', $title)) {
            return null;
        }
        if (preg_match('/\b(nba|basketball|nfl|nhl|mlb|baseball|hockey|rugby|f1|formula|shorts|pants?|trousers|jacket|windbreaker|hoodie|sweater|sweatshirt|tracksuit|track suit|training|pre.match|polo|vest|socks?|baby|onesie|romper|coat|t.shirt|tank|sleeveless)\b/iu', $title)) {
            return null;
        }
        if (! $profile['kids'] && ! preg_match('/jersey|jersry|camisa|\bkids\b|\bretro\b|\bplayer\b|\bhome\b|\baway\b/iu', $title)) {
            return null;
        }
        $kids = $profile['kids'];
        $retro = (bool) preg_match('/\bretro\b|\bvintage\b|retrô/iu', $title);
        $type = $kids ? 'Kit Infantil' : ($retro ? 'Retrô' : (preg_match('/\bplayer\b/iu', $title) ? 'Camisa Jogador' : 'Camisa Torcedor'));
        $entities = [];
        foreach (config('catalog_classification.clubs') as $club) {
            $entities[$club] = [$club, false];
        }
        foreach (config('catalog_classification.aliases') as $alias => $club) {
            $entities[$alias] = [$club, false];
        }
        foreach (config('catalog_classification.countries') as $alias => $country) {
            $entities[$alias] = [$country, true];
        }
        uksort($entities, fn ($a, $b) => strlen($b) <=> strlen($a));
        foreach ($entities as $alias => [$entity, $national]) {
            // Jordan also appears as a clothing brand on unrelated sports jerseys.
            if ($alias === 'Jordan' && ! preg_match('/^(?:(?:mens|kids|womens|retro)\s+)*Jordan\b/iu', $title)) {
                continue;
            }
            if (! preg_match('/(?<![\pL\pN])'.preg_quote($alias, '/').'(?![\pL\pN])/iu', $title)) {
                continue;
            }
            $season = null;
            if (preg_match('/\b((?:19|20)?\d{2})[\/-](\d{2})(\d{2})?\b/', $profile['text'], $m)) {
                $year = strlen($m[1]) === 4 ? $m[1] : ((int) $m[1] >= 50 ? '19' : '20').$m[1];
                $season = $year.'/'.($m[3] ?? $m[2]);
            } elseif (preg_match('/\b(?:19|20)\d{2}\b/', $profile['text'], $m)) {
                $season = $m[0];
            }
            if (! $kids && $season && (int) substr($season, 0, 4) < 2010) {
                $retro = true;
                $type = 'Retrô';
            }

            return ['type' => $type, 'price' => config('catalog_classification.prices.'.$type), 'club' => $entity, 'matched_alias' => $alias,
                'category' => $kids ? 'Infantil' : (preg_match('/\bwomens?\b|\bfeminin/iu', $title) ? 'Camisas femininas' : ($retro ? 'Clássicos' : ($national ? 'Seleções' : 'Clubes'))),
                'season' => $season, 'sizes' => $profile['sizes'] ?: ImportedSizeProfile::ADULT];
        }

        return null;
    }
}
