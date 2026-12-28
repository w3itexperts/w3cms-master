<?php

namespace Modules\AppManager\App\Support;

use App\Support\MarketplaceSiteKey;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modules\AppManager\App\Models\InstalledW3app;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appVersion;

class InstallationRegistry
{
    public const EVENTS = ['installed', 'updated', 'enabled', 'disabled', 'uninstalled'];

    public const STATUSES = ['active', 'disabled', 'uninstalled'];

    public static function normalizeDomain(?string $value): ?string
    {
        return MarketplaceSiteKey::normalize($value);
    }

    public static function resolveStatus(string $event, string $status, ?InstalledW3app $existing = null): ?string
    {
        $status = strtolower(trim($status));

        return match ($event) {
            'installed' => ($status === '' || $status === 'active') ? 'active' : null,
            'updated' => self::updatedStatus($status, $existing),
            'enabled' => ($status === '' || $status === 'active') ? 'active' : null,
            'disabled' => ($status === '' || $status === 'disabled') ? 'disabled' : null,
            'uninstalled' => ($status === '' || $status === 'uninstalled') ? 'uninstalled' : null,
            default => null,
        };
    }

    public static function apply(
        W3app $w3app,
        string $domain,
        string $event,
        string $status,
        ?W3appVersion $version
    ): ?InstalledW3app {
        try {
            return DB::transaction(function () use ($w3app, $domain, $event, $status, $version) {
                $row = self::findLocked((int) $w3app->id, $domain);

                return self::mutate($row, $w3app, $domain, $event, $status, $version);
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if ($e instanceof QueryException && (int) ($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }

            return DB::transaction(function () use ($w3app, $domain, $event, $status, $version, $e) {
                $row = self::findLocked((int) $w3app->id, $domain);
                if (! $row) {
                    throw $e;
                }

                return self::mutate($row, $w3app, $domain, $event, $status, $version);
            });
        }
    }

    private static function findLocked(int $w3appId, string $domain): ?InstalledW3app
    {
        return InstalledW3app::query()
            ->where('w3app_id', $w3appId)
            ->where('domain', $domain)
            ->lockForUpdate()
            ->first();
    }

    private static function mutate(
        ?InstalledW3app $row,
        W3app $w3app,
        string $domain,
        string $event,
        string $status,
        ?W3appVersion $version
    ): ?InstalledW3app {
        if ($event === 'uninstalled' && ! $row) {
            return null;
        }

        $now = now();
        $versionId = $version?->id;

        if (! $row) {
            $row = new InstalledW3app([
                'w3app_id' => $w3app->id,
                'domain' => $domain,
            ]);
            if ($event === 'installed') {
                $row->installed_at = $now;
            }
        }

        $sameVersion = $versionId === null || (int) $row->w3app_version_id === (int) $versionId;
        $sameStatus = (string) $row->status === $status;
        $isPersisted = $row->exists;

        if ($isPersisted && $sameVersion && $sameStatus && self::isRepeat($event, $row, $status)) {
            $row->last_checked_at = $now;
            $row->save();

            return $row;
        }

        if ($versionId !== null) {
            $row->w3app_version_id = $versionId;
        }

        $row->status = $status;
        $row->last_checked_at = $now;

        if ($event === 'installed') {
            $row->installed_at = $now;
            $row->enabled_at = $status === 'active' ? $now : $row->enabled_at;
            $row->disabled_at = null;
            $row->uninstalled_at = null;
        } elseif ($event === 'updated') {
            if ($status === 'active') {
                if ((string) $row->getOriginal('status') !== 'active' || ! $row->enabled_at) {
                    $row->enabled_at = $now;
                }
                $row->disabled_at = null;
            } elseif ($status === 'disabled') {
                if ((string) $row->getOriginal('status') !== 'disabled' || ! $row->disabled_at) {
                    $row->disabled_at = $now;
                }
            }
            $row->uninstalled_at = null;
        } elseif ($event === 'enabled') {
            $row->enabled_at = $now;
            $row->disabled_at = null;
            $row->uninstalled_at = null;
        } elseif ($event === 'disabled') {
            $row->disabled_at = $now;
            $row->uninstalled_at = null;
        } elseif ($event === 'uninstalled') {
            $row->uninstalled_at = $now;
        }

        $row->save();

        return $row;
    }

    private static function isRepeat(string $event, InstalledW3app $row, string $status): bool
    {
        if (! $row->exists) {
            return false;
        }

        return match ($event) {
            'installed' => (string) $row->status === 'active' && $status === 'active',
            'updated', 'enabled', 'disabled', 'uninstalled' => (string) $row->status === $status,
            default => false,
        };
    }

    private static function updatedStatus(string $status, ?InstalledW3app $existing): ?string
    {
        if (in_array($status, ['active', 'disabled'], true)) {
            return $status;
        }
        if ($status === '' && $existing && in_array((string) $existing->status, ['active', 'disabled'], true)) {
            return (string) $existing->status;
        }

        return null;
    }
}
