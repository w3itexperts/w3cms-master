<?php

namespace App\Support;

/**
 * Installation identity stored in installed_w3apps.domain.
 *
 * Host is lowercased; path case is preserved so subdirectory installs stay distinct.
 */
class MarketplaceSiteKey
{
    public static function fromAppUrl(): ?string
    {
        return self::normalize((string) config('app.url'));
    }

    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $value)) {
            return self::fromParsedUrl($value);
        }

        $value = preg_replace('/[?#].*$/', '', $value) ?? $value;
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (str_contains($value, '://')) {
            return null;
        }

        $slash = strpos($value, '/');
        $hostPort = $slash === false ? $value : substr($value, 0, $slash);
        $path = $slash === false ? '' : substr($value, $slash);

        return self::compose($hostPort, $path);
    }

    private static function fromParsedUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'http'));
        $host = strtolower((string) $parts['host']);
        $port = isset($parts['port']) ? (int) $parts['port'] : 0;
        $defaultPort = $scheme === 'https' ? 443 : 80;
        if ($port > 0 && $port !== $defaultPort) {
            $host .= ':'.$port;
        }

        return self::compose($host, (string) ($parts['path'] ?? ''));
    }

    private static function compose(string $hostPort, string $path): ?string
    {
        $hostPort = trim($hostPort);
        if ($hostPort === '') {
            return null;
        }

        if (str_contains($hostPort, ':')) {
            [$host, $port] = explode(':', $hostPort, 2);
            $host = strtolower(trim($host));
            $port = trim($port);
            if ($host === '' || $port === '' || ! ctype_digit($port)) {
                return null;
            }
            $hostPort = $host.':'.$port;
        } else {
            $hostPort = strtolower($hostPort);
        }

        if (! preg_match('/^[a-z0-9.-]+(?::\d+)?$/', $hostPort)) {
            return null;
        }

        $path = trim(str_replace('\\', '/', $path));
        $path = '/'.ltrim($path, '/');
        $path = rtrim($path, '/');
        if ($path === '/' || $path === '') {
            $path = '';
        }

        $key = $hostPort.$path;
        if ($key === '' || strlen($key) > 255) {
            return null;
        }

        return $key;
    }
}
