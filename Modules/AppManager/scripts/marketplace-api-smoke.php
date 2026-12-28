<?php

declare(strict_types=1);


// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
/**
 * Smoke-test legacy marketplace API routes (no Core changes).
 * Usage: php Modules/AppManager/scripts/marketplace-api-smoke.php [base_url]
 * Example: php Modules/AppManager/scripts/marketplace-api-smoke.php http://127.0.0.1:8000
 */

$base = rtrim($argv[1] ?? getenv('APP_URL') ?: 'http://127.0.0.1:8000', '/');

$endpoints = [
    ['GET', '/api/api/modules', 'modules'],
    ['GET', '/api/api/themes', 'themes'],
    ['GET', '/api/api/app_detail?slug=__none__', null],
    ['POST', '/api/api/module_versions', null],
    ['POST', '/api/api/install_report', null],
    ['GET', '/api/api/package_like?slug=__none__', null],
    ['GET', '/api/api/package_rating_stats?slug=__none__', null],
    ['GET', '/api/api/package_reviews?slug=__none__', null],
];

function line(string $label, bool $ok, string $detail = ''): void
{
    $mark = $ok ? 'OK' : 'FAIL';
    fwrite(STDOUT, sprintf("[%s] %s%s\n", $mark, $label, $detail !== '' ? ' — '.$detail : ''));
}

foreach ($endpoints as [$method, $path, $rootKey]) {
    $url = $base.$path;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_TIMEOUT => 30,
    ]);
    if ($method === 'POST') {
        $body = $path === '/api/api/module_versions'
            ? json_encode(['slugs' => ['nonexistent-slug-smoke']])
            : json_encode(['slug' => 'nonexistent-slug-smoke']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Content-Type: application/json']);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $json = is_string($raw) ? json_decode($raw, true) : null;
    $isJson = is_array($json);
    $hasSuccess = $isJson && array_key_exists('success', $json);

    if ($rootKey !== null && $isJson && $hasSuccess) {
        $hasRoot = array_key_exists($rootKey, $json);
        line("$method $path", $code < 500 && $hasRoot, "HTTP $code");
    } elseif (str_contains($path, 'app_detail')) {
        $ok = $isJson && $hasSuccess && ($json['success'] === false || isset($json['module']));
        line("$method $path", $code < 500 && $ok, "HTTP $code");
    } elseif (str_contains($path, 'install_report')) {
        $ok = $isJson && isset($json['success']);
        line("$method $path", $code < 500 && $ok, "HTTP $code");
    } elseif (str_contains($path, 'package_like') || str_contains($path, 'package_rating_stats') || str_contains($path, 'package_reviews')) {
        $ok = $isJson && $hasSuccess;
        line("$method $path", $code < 500 && $ok, "HTTP $code");
    } else {
        $ok = $isJson && ($json['success'] ?? false) && isset($json['versions']);
        line("$method $path", $code < 500 && $ok, "HTTP $code");
    }
}

fwrite(STDOUT, "Base URL: $base\n");