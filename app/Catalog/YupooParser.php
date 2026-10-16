<?php

namespace App\Catalog;

use App\Support\SupplierImageUrl;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;

class YupooParser
{
    public function listing(string $html, string $base, int $page = 1): array
    {
        $c = new Crawler($html);
        $albums = [];
        $c->filter('a[href*="/albums/"]')->each(function (Crawler $a) use (&$albums, $base) {
            if (! preg_match('~/albums/(\d+)~', $a->attr('href'), $m)) {
                return;
            }
            $title = trim($a->attr('title') ?: $a->text(''));
            if (! $title) {
                return;
            }
            $img = $a->filter('img');
            $cover = $img->count() ? ($img->attr('data-src') ?: $img->attr('src')) : null;
            $albums[$m[1]] = ['id' => $m[1], 'title' => mb_substr($title, 0, 255), 'url' => $base.'/albums/'.$m[1].'?uid=1', 'cover' => $this->image($cover)];
        });
        if (! $albums) {
            throw new RuntimeException('Página sem álbuns reconhecidos: possível bloqueio ou alteração do HTML. Nenhum produto foi desativado.');
        }
        $next = $c->filter('a[rel="next"], a.pagination__next');
        $hasNext = false;
        $next->each(function (Crawler $a) use (&$hasNext) {
            if ($a->attr('href') && ! str_contains($a->attr('class') ?? '', 'disabled')) {
                $hasNext = true;
            }
        });
        $c->filter('a[href]')->each(function (Crawler $a) use (&$hasNext, $page) {
            $query = parse_url($a->attr('href'), PHP_URL_QUERY);
            if ($query) {
                parse_str($query, $params);
                if (isset($params['page']) && (int) $params['page'] > $page) {
                    $hasNext = true;
                }
            }
        });

        return ['albums' => array_values($albums), 'has_next' => $hasNext];
    }

    public function album(string $html): array
    {
        $c = new Crawler($html);
        $images = [];
        $c->filter('img[data-origin-src], img[data-src], .image__image')->each(function (Crawler $n) use (&$images) {
            $u = $this->image($n->attr('data-origin-src') ?: $n->attr('data-src') ?: $n->attr('src'));
            if ($u) {
                $images[] = $u;
            }
        });
        if (! $images) {
            throw new RuntimeException('Álbum sem imagens reconhecidas.');
        }

        return SupplierImageUrl::originals($images);
    }

    public function image(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }
        $host = parse_url($url, PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https' && $host && preg_match('/(^|\.)(yupoo\.com|yupoocdn\.com)$/i', $host) ? $url : null;
    }
}
