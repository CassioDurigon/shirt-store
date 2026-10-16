<?php

namespace App\Services;

class PortugueseProductName
{
    public function isReviewed(string $name): bool
    {
        // Only publish descriptions whose remaining vocabulary has been reviewed.
        $description = $name;
        $clubs = array_unique(array_merge(config('catalog_classification.clubs'), array_values(config('catalog_classification.aliases')), array_values(config('catalog_classification.countries'))));
        usort($clubs, fn ($a, $b) => strlen($b) <=> strlen($a));
        foreach ($clubs as $club) {
            if ($name === $club || str_starts_with($name, $club.' ')) {
                $description = substr($name, strlen($club));
                break;
            }
        }
        $allowed = explode(' ', 'ª camisa retrô edição especial kit infantil versão copa do mundo longa manga jogador eurocopa goleiro feminina preto anos branco azul vermelho rosa campeões verde clássica amarelo e conceito de linha aniversário roxo dos campeão dourado comemorativa colaborativa final limitada ano laranja outubro novo cinza com temporada europa futebol bege da clube claro marrom escuro listras campeonato ícone autismo patrocinador para camuflado aranha negra bordado bordada bordô creme antirracismo mundial clubes obrigado pastel celestial dupla face memorial jogo vermelha sem fluorescente cropped');
        preg_match_all('/[^\W\d_]+/u', mb_strtolower($description), $matches);

        return ! array_diff($matches[0], $allowed) && ! preg_match('/\b(?:S|M|L|XL|XXL|XXXL|XXXXL|[234]XL)\b/', $name);
    }

    public function make(string $original, ?array $classification = null): string
    {
        $profile = (new ImportedSizeProfile)->parse($original);
        $text = preg_replace('/\x{FFFD}/u', '', $profile['text']);
        $text = preg_replace('/\b(women|men)[’\x27]s\b/iu', '$1s', $text);
        $text = preg_replace('/([a-z])(Kids|Womens|Mens)|\bkids(?=\d)/u', '$1 $2', $text);
        $text = preg_replace('/\b(?:mens?|womens?|kids?)\b/iu', ' $0 ', $text);
        $club = $classification['club'] ?? null;
        $season = $classification['season'] ?? null;
        if ($club) {
            $text = preg_replace('/(?<![\pL\pN])'.preg_quote($classification['matched_alias'], '/').'(?![\pL\pN])/iu', '', $text, 1);
        }
        if ($season) {
            $text = preg_replace('/\b(?:19|20)?\d{2}[\/-]\d{2}(?:\d{2})?\b/', '', $text, 1);
            $text = preg_replace('/\b'.preg_quote($season, '/').'\b/', '', $text, 1);
        } else {
            $text = preg_replace_callback('/\b((?:19|20)?\d{2})[\/-](\d{2})(\d{2})?\b/', function ($m) {
                $year = strlen($m[1]) === 4 ? $m[1] : ((int) $m[1] >= 50 ? '19' : '20').$m[1];

                return $year.'/'.($m[3] ?? $m[2]);
            }, $text);
        }
        $tags = [];
        if ($club) {
            foreach ([5 => 'fifth|5th', 4 => 'fourth|4th', 3 => 'third|3rd', 2 => 'away|second|2nd', 1 => 'home|first|1st'] as $number => $pattern) {
                if (preg_match('/\b(?:'.$pattern.')\b/i', $text)) {
                    $tags[] = $number.'ª camisa';
                    break;
                }
            }
            $text = preg_replace('/\b(home|away|third|fourth|fifth|first|second|[1-5](?:st|nd|rd|th))(?:\s+(?:game|stadium))?\b/i', '', $text);
            if ($profile['kids']) {
                $tags[] = 'Kit infantil';
            }
            if (preg_match('/\bwomens?\b|\bfemale\b|\bladies\b/iu', $text)) {
                $tags[] = 'Feminina';
            }
            if (($classification['type'] ?? '') === 'Retrô') {
                $tags[] = 'Retrô';
            }
            if (($classification['type'] ?? '') === 'Camisa Jogador') {
                $tags[] = 'Versão jogador';
            }
            $text = preg_replace('/\b(?:mens?|womens?|male|female|ladies|kids?|jerseys?|jersry|shirts?|kits?|retro|vintage|player(?:\s+(?:version|versi|issue))?)\b/iu', '', $text);
        }
        $text = preg_replace('/\b(\d+)(?:st|nd|rd|th)\s+anniversary(?:\s+edition)?\b/i', 'Edição $1 anos', $text);
        $phrases = config('catalog_portuguese.phrases');
        foreach (config('catalog_classification.clubs') as $properName) {
            $phrases[$properName] = $properName;
        }
        foreach (config('catalog_classification.aliases') as $alias => $properName) {
            $phrases[$alias] = $properName;
        }
        foreach (config('catalog_portuguese.teams') as $properName) {
            $phrases[$properName] = $properName;
        }
        uksort($phrases, fn ($a, $b) => strlen($b) <=> strlen($a));
        $protected = [];
        foreach ($phrases as $from => $to) {
            $text = preg_replace_callback('/(?<![\pL\pN])'.preg_quote($from, '/').'(?![\pL\pN])/iu', function () use (&$protected, $to) {
                $key = '§'.count($protected).'§';
                $protected[$key] = $to;

                return $key;
            }, $text);
        }
        // Team/player/brand names remain proper nouns; translate only catalog terminology.
        $words = config('catalog_portuguese.words');
        $text = preg_replace_callback('/\b[a-z]+\b/iu', fn ($m) => $words[mb_strtolower($m[0])] ?? $m[0], $text);
        $text = strtr($text, $protected);
        $text = preg_replace('/\b(?:S|M|L|XL|XXL|XXXL|XXXXL|[234]XL)\b/', '', $text);
        $text = preg_replace('/\b(?:sizes?|tamanhos?)\s*[:：]?/iu', '', $text);
        $text = preg_replace('/\b(?:no\s*)?1\s*:\s*1\b/i', '', $text);
        $text = preg_replace('/\(\s*\)|\[\s*\]|\b(?:size)\b/iu', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text, " \t\n\r\0\x0B:,-/");
        if ($text !== '') {
            $tags[] = mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
        }
        $prefix = trim(($club ?? '').' '.($season ?? ''));
        $name = trim(preg_replace('/\s+/u', ' ', str_replace('—', ' ', implode(' ', array_filter([$prefix, ...array_unique($tags)])))));

        return mb_substr($name ?: 'Peça para revisão', 0, 200);
    }
}
