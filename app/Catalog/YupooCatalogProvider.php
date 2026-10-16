<?php

namespace App\Catalog;

use App\Models\Setting;
use App\Support\DownloadLimitExceeded;
use App\Support\HttpDownloadLimit;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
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
        $url = config('shop.import_url') ?? Setting::valueOf('yupoo_url', config('shop.yupoo_url'));
        if (! self::validUrl($url)) {
            throw new RuntimeException('Configure uma URL HTTPS válida de catálogo Yupoo.');
        }

        return 'https://'.parse_url($url, PHP_URL_HOST);
    }

    private ?float $startedAt = null;

    private function fetch(string $url): string
    {
        $this->startedAt ??= microtime(true);
        $failure = 'Falha de conexão com o fornecedor.';
        for ($attempt = 0; $attempt < 3; $attempt++) {
            if ($attempt > 0) {
                usleep($attempt * 1000000);
            }
            usleep(max(0, min(config('shop.sync_delay_ms'), 5000)) * 1000);
            $remaining = (int) (config('shop.sync_seconds', 600) - (microtime(true) - $this->startedAt));
            if ($remaining < 2) {
                throw new CatalogImportException('Limite de duração atingido.');
            }
            try {
                $r = Http::timeout(min(30, $remaining))->connectTimeout(min(15, $remaining))->withOptions(HttpDownloadLimit::options(5000000))->withHeaders(['User-Agent' => 'Mozilla/5.0', 'Referer' => $this->base().'/'])->get($url);
            } catch (ConnectionException|TransferException|DownloadLimitExceeded $e) {
                $failure = 'Tempo de resposta excedido ou conexão indisponível.';

                continue;
            }
            if ($r->successful() && strlen($r->body()) <= 5000000) {
                return $r->body();
            }
            $failure = 'O fornecedor respondeu HTTP '.$r->status().'.';
            if (! in_array($r->status(), [408, 429, 500, 502, 503, 504, 567], true)) {
                break;
            }
        }

        throw new CatalogImportException($failure.' Não foi possível obter a página após as tentativas automáticas.');
    }

    public function getAlbums(): array
    {
        $this->startedAt = microtime(true);
        $all = [];
        $pages = [];
        $base = $this->base();
        for ($page = 1; $page <= config('shop.sync_pages'); $page++) {
            try {
                $result = $this->parser->listing($this->fetch($base.'/albums?tab=gallery&page='.$page), $base, $page);
            } catch (CatalogImportException $e) {
                throw new CatalogImportException('Página '.$page.': '.$e->getMessage(), previous: $e);
            }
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

        // Yupoo gallery links use uid=1; omitting it can return 404 for existing albums.
        return ['images' => $this->parser->album($this->fetch($this->base().'/albums/'.$id.'?uid=1'))];
    }
}
