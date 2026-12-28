<?php

namespace Modules\AppManager\App\Support;

use App\Support\ModuleDependencies;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appVersion;

class MarketplaceApiPresenter
{
    private const NO_IMAGE = 'images/noimage.jpg';

    /**
     * Map storefront request type to w3apps.type values.
     *
     * @return list<string>
     */
    public static function resolveTypes(?string $requestType, string $default): array
    {
        $type = $requestType !== null && $requestType !== '' ? strtoupper($requestType) : $default;

        return match ($type) {
            'P', 'M' => ['M', 'P'],
            'T' => ['T'],
            'A' => ['A'],
            default => [$default === 'P' ? 'M' : $default],
        };
    }

    public static function storefrontAssetUrl(?string $path): string
    {
        if (! $path) {
            return self::absoluteUrl(self::NO_IMAGE);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return self::forceHttpsIfConfigured($path);
        }

        if (! W3appStorage::exists($path)) {
            return self::absoluteUrl(self::NO_IMAGE);
        }

        if (W3appStorage::isManagedPath($path)) {
            $url = W3appStorage::url($path);

            return $url ? self::forceHttpsIfConfigured($url) : self::absoluteUrl(self::NO_IMAGE);
        }

        return self::absoluteUrl($path);
    }

    public static function absoluteUrl(string $pathOrUrl): string
    {
        $url = str_starts_with($pathOrUrl, 'http')
            ? $pathOrUrl
            : asset(ltrim($pathOrUrl, '/'));

        return self::forceHttpsIfConfigured($url);
    }

    private static function forceHttpsIfConfigured(string $url): string
    {
        if (! config('appmanager.marketplace_api.force_https', true) || ! str_starts_with($url, 'http://')) {
            return $url;
        }

        $configured = (string) (config('app.asset_url') ?: config('app.url'));
        $configuredHttps = str_starts_with($configured, 'https://');
        $requestHttps = false;
        try {
            $requestHttps = app()->bound('request') && request()->isSecure();
        } catch (\Throwable $e) {
            $requestHttps = false;
        }

        if ($configuredHttps || $requestHttps) {
            return 'https://'.substr($url, 7);
        }

        return $url;
    }

    /**
     * @return array<int, string>
     */
    public static function screenshotUrls(W3app $w3app): array
    {
        $urls = [];

        if ($w3app->relationLoaded('screenshotFilesForStorefront')) {
            foreach ($w3app->screenshotFilesForStorefront as $file) {
                if ($file->file && W3appStorage::exists($file->file)) {
                    $urls[] = self::storefrontAssetUrl($file->file);
                }
            }
        }

        if ($urls !== []) {
            sort($urls);

            return array_values($urls);
        }

        // Legacy CSV-style screenshots on w3app row (if present in DB from older rows).
        $legacy = array_filter(array_map('trim', explode(',', (string) ($w3app->screenshots ?? ''))));
        foreach ($legacy as $shot) {
            $urls[] = str_contains($shot, '://')
                ? self::forceHttpsIfConfigured($shot)
                : self::storefrontAssetUrl('modules/appmanager/uploads/'.$w3app->slug.'/'.$shot);
        }
        sort($urls);

        return array_values($urls);
    }

    /**
     * @return array<int, string>
     */
    public static function tagsFromFeatureTags(?string $featureTags): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $featureTags))));
    }

    public static function packageUrl(W3app $w3app, ?W3appVersion $version = null): ?string
    {
        $version = $version ?? $w3app->publishedVersion;
        if (! $version || (int) $version->release_status !== 1) {
            return null;
        }
        $file = $version->package_file;
        if (! $file || ! self::packageExistsOnDisk($file)) {
            return null;
        }

        $slug = trim((string) $w3app->slug);
        if ($slug === '') {
            return null;
        }

        return self::absoluteUrl(route('appmanager.api.package', ['slug' => $slug]));
    }

    public static function packageExistsOnDisk(string $relativePath): bool
    {
        if (str_starts_with($relativePath, 'http')) {
            return true;
        }

        return W3appStorage::exists($relativePath);
    }

    /**
     * Legacy list/detail object for themes or modules APIs.
     */
    public static function toStorefrontObject(W3app $w3app, bool $includeDownloads = false): \stdClass
    {
        $version = $w3app->publishedVersion;
        $package = self::packageUrl($w3app, $version);
        $author = $w3app->author;
        $screenshots = self::screenshotUrls($w3app);
        $tags = self::tagsFromFeatureTags($w3app->feature_tags);

        $item = new \stdClass;
        $item->title = $w3app->title;
        $item->slug = $w3app->slug;
        $item->author_email = $author?->email ?? '';
        $item->logo = self::storefrontAssetUrl($w3app->icon ?: null);
        $item->preview_image = $w3app->preview_image
            ? self::storefrontAssetUrl($w3app->preview_image)
            : self::storefrontAssetUrl(null);
        $item->screenshots = $screenshots;
        $item->tags = $tags;
        $item->package = $package ?? '';
        $item->demo_link = $w3app->demo_link ?? '';
        $item->documentation_link = $w3app->documentation_link ?? '';
        $item->excerpt = (string) ($w3app->excerpt ?? '');
        $item->description = $w3app->description ?? '';
        $item->launching_date = $w3app->launching_date?->format('Y-m-d H:i:s') ?? $w3app->launching_date;
        $item->feature_tags = $w3app->feature_tags ?? '';
        $updated = self::marketplaceUpdatedAt($w3app);
        $item->updated_at = $updated?->toIso8601String() ?? (string) $w3app->updated_at;
        $item->type = $w3app->type;
        $item->classification = self::classification($w3app);
        $item->classification_label = self::classificationLabel($w3app);
        $item->parent_slug = $w3app->parent?->slug;
        $item->is_core = (bool) $w3app->is_core;

        if ($includeDownloads) {
            $item->downloads = (int) ($w3app->downloads_count ?? 0);
        }

        if (in_array($w3app->type, ['T', 'A'], true)) {
            $item->admin_theme = $w3app->type === 'A';
        }

        $item->author = $author;

        // Optional backward-compatible extensions (Core may ignore).
        if ($version) {
            $item->version = $version->version;
            $item->latest_version = $version->version;
            if ($version->package_size) {
                $item->package_size = (int) $version->package_size;
                $item->size = W3app::humanFileSize((int) $version->package_size);
            }
            if ($version->minimum_w3cms_version) {
                $item->minimum_w3cms_version = $version->minimum_w3cms_version;
            }
            if ($version->minimum_php_version) {
                $item->minimum_php_version = $version->minimum_php_version;
            }
        }

        self::applyEngagementMetrics($item, $w3app);

        if ($w3app->relationLoaded('dependencies')) {
            $item->dependencies = self::dependencyList($w3app);
        }

        return $item;
    }

    /**
     * App detail payload (associative array as legacy API).
     *
     * @return array<string, mixed>
     */
    public static function toDetailArray(W3app $w3app): array
    {
        $version = $w3app->publishedVersion;
        $author = $w3app->author;

        $data = [
            'title' => $w3app->title,
            'slug' => $w3app->slug,
            'author_email' => $author?->email ?? '',
            'logo' => self::storefrontAssetUrl($w3app->icon ?: null),
            'preview_image' => $w3app->preview_image
                ? self::storefrontAssetUrl($w3app->preview_image)
                : self::storefrontAssetUrl(null),
            'screenshots' => self::screenshotUrls($w3app),
            'tags' => self::tagsFromFeatureTags($w3app->feature_tags),
            'package' => self::packageUrl($w3app, $version) ?? '',
            'demo_link' => $w3app->demo_link ?? '',
            'documentation_link' => $w3app->documentation_link ?? '',
            'excerpt' => (string) ($w3app->excerpt ?? ''),
            'description' => $w3app->description ?? '',
            'launching_date' => $w3app->launching_date?->format('Y-m-d') ?? $w3app->launching_date,
            'feature_tags' => $w3app->feature_tags ?? '',
            'updated_at' => self::marketplaceUpdatedAt($w3app)?->toIso8601String() ?? (string) $w3app->updated_at,
            'type' => $w3app->type,
            'classification' => self::classification($w3app),
            'classification_label' => self::classificationLabel($w3app),
            'parent_slug' => $w3app->parent?->slug,
            'parent_title' => $w3app->parent?->title,
            'downloads' => (int) ($w3app->downloads_count ?? 0),
            'technology_platform' => $w3app->technology_platform,
            'technology' => $w3app->platformLabel(),
            'is_core' => (bool) $w3app->is_core,
        ];

        if ($version) {
            $data['version'] = $version->version;
            $data['latest_version'] = $version->version;
            if ($version->package_size) {
                $data['package_size'] = (int) $version->package_size;
                $data['size'] = W3app::humanFileSize((int) $version->package_size);
            }
            if ($version->release_notes) {
                $data['release_notes'] = $version->release_notes;
            }
            $data['minimum_w3cms_version'] = $version->minimum_w3cms_version;
            $data['minimum_php_version'] = $version->minimum_php_version;
        }

        if ($author) {
            $data['author'] = [
                'name' => $author->name,
                'email' => $author->email,
                'company' => $author->company,
            ];
        }

        if ($w3app->relationLoaded('versions')) {
            $publishedVersions = $w3app->versions
                ->filter(fn ($row) => (int) $row->release_status === 1)
                ->sortByDesc(function ($row) {
                    $stamp = $row->released_at ?? $row->created_at;

                    return $stamp ? $stamp->timestamp : 0;
                })
                ->values();

            $data['versions'] = $publishedVersions
                ->map(function ($row, $index) {
                    $released = $row->released_at ?? $row->created_at;

                    return [
                        'version' => $row->version,
                        'release_type' => $row->release_type,
                        'release_type_label' => $row->releaseTypeLabel(),
                        'release_notes' => $row->release_notes,
                        'released_at' => $row->released_at?->toIso8601String(),
                        'release_date' => $released ? $released->format('Y-m-d') : null,
                        'created_at' => $row->created_at?->toIso8601String(),
                        'is_latest' => $index === 0,
                    ];
                })
                ->all();
        }

        if ($w3app->relationLoaded('dependencies')) {
            $data['dependencies'] = self::dependencyList($w3app);
        }

        $data['likes_count'] = (int) ($w3app->likes_count ?? 0);

        $approvedAvg = $w3app->user_reviews_avg_rating ?? null;
        $approvedCount = (int) ($w3app->user_reviews_count ?? 0);
        if ($approvedCount > 0 && $approvedAvg !== null) {
            $data['rating_average'] = round((float) $approvedAvg, 1);
            $data['rating_count'] = $approvedCount;
        }

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function dependencyList(W3app $w3app): array
    {
        return $w3app->dependencies
            ->map(function ($dep) {
                $depApp = $dep->dependencyW3app;

                return [
                    'dependency_type' => $dep->dependency_type,
                    'type' => ModuleDependencies::typeFromCode((string) $dep->dependency_type),
                    'dependency_w3app_id' => $dep->dependency_w3app_id,
                    'slug' => $depApp?->slug,
                    'title' => $depApp?->title,
                    'minimum_version' => $dep->minimum_version,
                    'maximum_version' => $dep->maximum_version,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>|\stdClass  $target
     */
    public static function applyEngagementMetrics(array|\stdClass $target, W3app $w3app, ?int $userId = null): void
    {
        $likesCount = (int) ($w3app->likes_count ?? 0);
        $approvedCount = (int) ($w3app->user_reviews_count ?? 0);
        $approvedAvg = $w3app->user_reviews_avg_rating ?? null;

        if ($target instanceof \stdClass) {
            $target->likes_count = $likesCount;
            if ($approvedCount > 0 && $approvedAvg !== null) {
                $target->rating_average = round((float) $approvedAvg, 1);
                $target->rating_count = $approvedCount;
            }
            if ($userId) {
                $target->user_liked = (bool) ($w3app->user_liked ?? false);
            }

            return;
        }

        $target['likes_count'] = $likesCount;
        if ($approvedCount > 0 && $approvedAvg !== null) {
            $target['rating_average'] = round((float) $approvedAvg, 1);
            $target['rating_count'] = $approvedCount;
        }
        if ($userId) {
            $target['user_liked'] = (bool) ($w3app->user_liked ?? false);
        }
    }

    public static function marketplaceUpdatedAt(W3app $w3app): ?\Illuminate\Support\Carbon
    {
        $stamp = $w3app->updated_at;
        $version = $w3app->publishedVersion;
        if ($version) {
            $release = $version->released_at ?? $version->updated_at;
            if ($release && (! $stamp || $release->greaterThan($stamp))) {
                $stamp = $release;
            }
        }

        return $stamp;
    }

    public static function classification(W3app $w3app): string
    {
        if ($w3app->is_core) {
            return 'core';
        }
        $parentKey = W3appSchema::parentForeignKey();
        if (! empty($w3app->{$parentKey})) {
            return 'addon';
        }

        return 'module';
    }

    public static function classificationLabel(W3app $w3app): string
    {
        return match (self::classification($w3app)) {
            'core' => 'Core',
            'addon' => 'Add-on',
            default => 'Module',
        };
    }

    public static function readPackageVersionFromZip(W3app $w3app): string
    {
        $version = $w3app->publishedVersion;
        $relative = $version?->package_file;
        if (! $relative || str_starts_with($relative, 'http')) {
            return '';
        }

        $path = W3appStorage::absolutePath($relative);
        if (! $path) {
            return '';
        }

        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            return '';
        }

        $found = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (substr_count($entry, '/') === 1 && str_ends_with($entry, '/module.json')) {
                $json = json_decode((string) $zip->getFromIndex($i), true);
                if (is_array($json) && ! empty($json['version'])) {
                    $found = (string) $json['version'];
                }
                break;
            }
        }
        $zip->close();

        return $found;
    }
}