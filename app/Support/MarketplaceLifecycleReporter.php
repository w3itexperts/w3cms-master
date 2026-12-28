<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Nwidart\Modules\Laravel\Module as NwidartModule;

/**
 * Best-effort AppManager install/download telemetry. Failures must never
 * change the result of a successful local module operation.
 */
class MarketplaceLifecycleReporter
{
    public static function siteKey(): ?string
    {
        return MarketplaceSiteKey::fromAppUrl();
    }

    /**
     * @param  NwidartModule|object|null  $module
     */
    public static function report(string $event, $module, ?string $status = null): void
    {
        if (! is_object($module) || ! method_exists($module, 'get')) {
            return;
        }

        $slug = trim((string) $module->get('slug'));
        $version = trim((string) $module->get('version'));
        if ($status === null && method_exists($module, 'isEnabled')) {
            $status = $module->isEnabled() ? 'active' : 'disabled';
        }

        self::reportIdentity($event, $slug, $version, $status);
    }

    public static function reportIdentity(string $event, string $slug, string $version, ?string $status = null): void
    {
        $slug = trim($slug);
        $version = trim($version);
        if ($slug === '' || $version === '') {
            return;
        }

        $domain = self::siteKey();
        if ($domain === null) {
            return;
        }

        $status = $status ?: self::defaultStatus($event);
        if ($status === null) {
            return;
        }

        try {
            $url = preg_replace('/\/modules$/', '/install_report', (string) config('constants.modules_api'));
            Http::timeout(3)
                ->connectTimeout(2)
                ->withHeaders([
                    'User-Agent' => 'W3CMS-Core-Marketplace/1.0',
                    'Accept' => 'application/json',
                ])
                ->post($url, [
                    'slug' => $slug,
                    'domain' => $domain,
                    'event' => $event,
                    'status' => $status,
                    'version' => $version,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Modules lifecycle report failed.', [
                'event' => $event,
                'slug' => $slug,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function packageDownloadHeaders(string $reason): array
    {
        $reason = strtolower(trim($reason));
        if (! in_array($reason, ['install', 'update'], true)) {
            $reason = 'install';
        }

        $headers = [
            'User-Agent' => 'W3CMS-Core-Marketplace/1.0',
            'X-W3CMS-Download-Reason' => $reason,
        ];

        $siteKey = self::siteKey();
        if ($siteKey !== null) {
            $headers['X-W3CMS-Site-Key'] = $siteKey;
        }

        return $headers;
    }

    private static function defaultStatus(string $event): ?string
    {
        return match ($event) {
            'installed', 'enabled' => 'active',
            'disabled' => 'disabled',
            'uninstalled' => 'uninstalled',
            default => null,
        };
    }
}
