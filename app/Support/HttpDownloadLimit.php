<?php

namespace App\Support;

use Psr\Http\Message\ResponseInterface;

class HttpDownloadLimit
{
    public static function options(int $bytes): array
    {
        return [
            'allow_redirects' => false,
            // Do not allow a small compressed response to expand beyond the download cap.
            'decode_content' => false,
            'on_headers' => function (ResponseInterface $response) use ($bytes) {
                if ((float) $response->getHeaderLine('Content-Length') > $bytes) {
                    throw new DownloadLimitExceeded('Remote response exceeds the allowed size.');
                }
            },
            'progress' => function ($total, $downloaded) use ($bytes) {
                if ($total > $bytes || $downloaded > $bytes) {
                    throw new DownloadLimitExceeded('Remote response exceeds the allowed size.');
                }
            },
        ];
    }
}
