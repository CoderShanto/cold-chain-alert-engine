<?php

namespace App\Services;

use InvalidArgumentException;

class SsrfGuard
{
    public static function assertSafeUrl(string $url): void
    {
        $parts = parse_url($url);

        if (! $parts || empty($parts['host'])) {
            throw new InvalidArgumentException('Invalid URL.');
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Only http/https allowed.');
        }

        $host = strtolower($parts['host']);

        // Local testing exception: exact hostname and port only.
        if (
            app()->environment('local')
            && $host === 'host.docker.internal'
            && $scheme === 'http'
            && ($parts['port'] ?? null) === 8080
        ) {
            return;
        }

        // Block localhost.
        if ($host === 'localhost') {
            throw new InvalidArgumentException('Localhost is not allowed.');
        }

        // Resolve hostname or validate IP.
        $ip = filter_var($host, FILTER_VALIDATE_IP)
            ? $host
            : gethostbyname($host);

        // Block private and reserved IP addresses.
        if (! filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        )) {
            throw new InvalidArgumentException('Private/reserved IP is not allowed.');
        }
    }
}
