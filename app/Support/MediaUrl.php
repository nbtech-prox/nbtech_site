<?php

namespace App\Support;

class MediaUrl
{
    /**
     * Em desenvolvimento, URLs geradas com localhost/127.0.0.1 são convertidas
     * para o caminho relativo para funcionarem independentemente do host.
     */
    public static function normalize(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $path = parse_url($url, PHP_URL_PATH);

        if (in_array($host, ['localhost', '127.0.0.1'], true) && is_string($path) && $path !== '') {
            return $path;
        }

        return $url;
    }
}
