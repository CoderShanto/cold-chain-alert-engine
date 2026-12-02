<?php

namespace App\Services;

use InvalidArgumentException;

class SsrfGuard
{
    public static function assertSafeUrl(string $url): void
    {
        $parts = parse_url($url);

        if (!$parts || empty($parts['host'])) {
            throw new InvalidArgumentException('Invalid URL.');
        }

        // শুধুমাত্র http/https অনুমতি
        if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            throw new InvalidArgumentException('Only http/https allowed.');
        }

        $host = $parts['host'];

        // localhost ব্লক
        if (preg_match('/^localhost$/i', $host)) {
            throw new InvalidArgumentException('Localhost is not allowed.');
        }

        // IP address কিনা চেক
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);

        // Private/reserved IP ব্লক
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new InvalidArgumentException('Private/reserved IP is not allowed.');
        }
    }
}