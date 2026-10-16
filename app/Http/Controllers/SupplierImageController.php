<?php

namespace App\Http\Controllers;

use App\Support\DownloadLimitExceeded;
use App\Support\HttpDownloadLimit;
use App\Support\SupplierImageUrl;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class SupplierImageController
{
    public function __invoke(Request $request)
    {
        $url = $request->query('url');
        abort_unless(is_string($url) && SupplierImageUrl::valid($url), 404);
        $disk = Storage::disk('local');
        $key = 'supplier-images/'.hash('sha256', $url);
        if (! $disk->exists($key)) {
            $account = explode('/', ltrim(parse_url($url, PHP_URL_PATH), '/'))[0];
            try {
                $response = Http::timeout(15)->connectTimeout(5)
                    ->withOptions(HttpDownloadLimit::options(15000000))
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0', 'Referer' => 'https://'.$account.'.x.yupoo.com/'])
                    ->get($url);
                $body = $response->body();
                $info = @getimagesizefromstring($body);
                abort_unless($response->successful() && strlen($body) <= 15000000
                    && in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true), 502);
                $disk->put($key, $body);
            } catch (ConnectionException|TransferException|DownloadLimitExceeded $e) {
                abort(502);
            }
        }

        return response()->file($disk->path($key), ['Cache-Control' => 'public, max-age=604800']);
    }
}
