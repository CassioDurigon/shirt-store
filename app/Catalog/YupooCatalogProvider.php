<?php

namespace App\Catalog;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class YupooCatalogProvider implements CatalogProvider
{
    public function __construct(private YupooParser $parser) {}

    public static function validUrl(string $url): bool
    {
        return (bool) preg_match('~^https://[a-z0-9-]+\.x\.yupoo\.com/albums(?:\?[^#]*)?$~iD', $url);
    }

    private function base(): string
    {
        $url = Setting::valueOf('yupoo_url', config('shop.yupoo_url'));
        if (! self::validUrl($url)) {
            throw new RuntimeException('Configure uma URL HTTPS válida de catálogo Yupoo.');
        }

        return 'https://'.parse_url($url, PHP_URL_HOST);
    }

    private ?float $startedAt = null;

    private function fetch(string $url): string
    {
        $this->startedAt ??= microtime(true);
        usleep(max(0, min(config('shop.sync_delay_ms'), 5000)) * 1000);
        $remaining = (int) (config('shop.sync_seconds', 600) - (microtime(true) - $this->startedAt));
        if ($remaining < 2) {
            throw new RuntimeException('Limite de duração atingido.');
        }
        $r = Http::timeout(min(12, $remaining))->connectTimeout(min(5, $remaining))->withOptions(['allow_redirects' => false])->withHeaders(['User-Agent' => 'OnzeCatalog/1.0'])->get($url);
        if (! $r->successful() || strlen($r->body()) > 5000000) {
            throw new RuntimeException('Fonte indisponível ou resposta inválida.');
        }

        return $r->body();
    }

    public function getAlbums(): array
    {
        $this->startedAt = microtime(true);
        $all = [];
        $pages = [];
        $base = $this->base();
        for ($page = 1; $page <= config('shop.sync_pages'); $page++) {
            $result = $this->parser->listing($this->fetch($base.'/albums?tab=gallery&page='.$page), $base, $page);
            $ids = array_column($result['albums'], 'id');
            sort($ids);
            $fingerprint = hash('sha256', json_encode($ids));
            if (isset($pages[$fingerprint])) {
                throw new RuntimeException('Paginação repetida: listagem incompleta.');
            }
            $pages[$fingerprint] = true;
            foreach ($result['albums'] as $a) {
                $all[$a['id']] = $a;
            }
            if (! $result['has_next']) {
                return array_values($all);
            }
        }
        throw new RuntimeException('Limite de páginas atingido. Aumente YUPOO_MAX_PAGES no CLI; disponibilidade não alterada.');
    }

    public function getAlbum(string $id): array
    {
        if (! ctype_digit($id)) {
            throw new RuntimeException('ID de álbum inválido.');
        }

        return ['images' => $this->parser->album($this->fetch($this->base().'/albums/'.$id))];
    }
}
