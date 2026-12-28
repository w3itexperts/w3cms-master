<?php

namespace Modules\AppManager\App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Persistent W3App uploads live on the public disk under w3apps-files/.
 * Static AppManager CSS/JS/images stay in the module assets symlink.
 */
class W3appStorage
{
    public const DISK = 'public';

    public const ROOT = 'w3apps-files';

    public const LEGACY_PREFIX = 'modules/appmanager/uploads';

    public static function disk()
    {
        return Storage::disk(self::DISK);
    }

    public static function appDir(int $w3appId): string
    {
        return self::ROOT.'/'.$w3appId;
    }

    public static function packagesDir(int $w3appId): string
    {
        return self::appDir($w3appId).'/packages';
    }

    public static function screenshotsDir(int $w3appId): string
    {
        return self::appDir($w3appId).'/screenshots';
    }

    public static function assetsDir(int $w3appId): string
    {
        return self::ROOT.'/assets/'.$w3appId;
    }

    public static function presetsDir(int $w3appId): string
    {
        return self::ROOT.'/theme-presets/'.$w3appId;
    }

    public static function categoriesDir(): string
    {
        return self::ROOT.'/categories';
    }

    public static function isManagedPath(?string $path): bool
    {
        $path = self::normalize($path);
        if ($path === '') {
            return false;
        }

        return str_starts_with($path, self::ROOT.'/')
            || str_starts_with($path, self::LEGACY_PREFIX.'/');
    }

    public static function normalize(?string $path): string
    {
        if (! $path) {
            return '';
        }
        $path = str_replace('\\', '/', trim($path));
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return ltrim($path, '/');
    }

    public static function exists(?string $path): bool
    {
        $absolute = self::absolutePath($path);

        return $absolute !== null && is_file($absolute);
    }

    public static function absolutePath(?string $path): ?string
    {
        $path = self::normalize($path);
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return null;
        }

        if (str_starts_with($path, self::ROOT.'/')) {
            $stored = self::disk()->path($path);

            return is_file($stored) ? $stored : null;
        }

        $legacy = public_path($path);
        if (is_file($legacy)) {
            return $legacy;
        }

        $moduleLegacy = module_path('AppManager', 'resources/assets/'.ltrim(str_replace('modules/appmanager/', '', $path), '/'));
        if (is_file($moduleLegacy)) {
            return $moduleLegacy;
        }

        return null;
    }

    public static function url(?string $path): ?string
    {
        $path = self::normalize($path);
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        if (str_starts_with($path, self::ROOT.'/')) {
            self::ensurePublicLink();

            return asset('storage/'.$path);
        }

        return asset($path);
    }

    public static function size(?string $path): ?int
    {
        $absolute = self::absolutePath($path);

        return $absolute ? (int) filesize($absolute) : null;
    }

    public static function checksum(?string $path): ?string
    {
        $absolute = self::absolutePath($path);

        return $absolute ? hash_file('sha256', $absolute) : null;
    }

    public static function storeUpload(UploadedFile $file, string $dir, string $basename): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $name = $basename.'-'.Str::lower(Str::random(8)).'.'.$ext;
        $relative = trim($dir, '/').'/'.$name;
        $file->storeAs(trim($dir, '/'), $name, self::DISK);

        return $relative;
    }

    public static function storeLocalFile(string $sourcePath, string $dir, string $basename = 'package', string $extension = 'zip'): string
    {
        $name = $basename.'-'.strtolower(bin2hex(random_bytes(4))).'.'.$extension;
        $relative = trim($dir, '/').'/'.$name;
        $stream = fopen($sourcePath, 'rb');
        if ($stream === false) {
            return '';
        }
        $ok = self::disk()->put($relative, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }
        @unlink($sourcePath);
        if (! $ok) {
            return '';
        }

        return $relative;
    }

    public static function delete(?string $path): void
    {
        $path = self::normalize($path);
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }
        if (str_starts_with($path, self::ROOT.'/')) {
            self::disk()->delete($path);

            return;
        }
        $absolute = self::absolutePath($path);
        if ($absolute) {
            @unlink($absolute);
        }
    }

    public static function deleteAppDirectory(int $w3appId): void
    {
        self::disk()->deleteDirectory(self::appDir($w3appId));
        self::disk()->deleteDirectory(self::assetsDir($w3appId));
        self::disk()->deleteDirectory(self::presetsDir($w3appId));
    }

    public static function ensurePublicLink(): void
    {
        $link = public_path('storage');
        $target = storage_path('app/public');
        File::ensureDirectoryExists($target);
        if (file_exists($link) || is_link($link)) {
            return;
        }
        try {
            File::link($target, $link);
        } catch (\Throwable $e) {
            // storage:link may require elevated rights on Windows; callers still write to the disk.
        }
    }

    /**
     * Map a legacy public/module path onto the new public-disk relative path.
     */
    public static function mappedRelativePath(string $legacyPath): ?string
    {
        $path = self::normalize($legacyPath);
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return null;
        }
        if (str_starts_with($path, self::ROOT.'/')) {
            return $path;
        }
        if (str_starts_with($path, self::LEGACY_PREFIX.'/w3apps/')) {
            return self::ROOT.'/'.substr($path, strlen(self::LEGACY_PREFIX.'/w3apps/'));
        }
        if (str_starts_with($path, self::LEGACY_PREFIX.'/')) {
            return self::ROOT.'/'.substr($path, strlen(self::LEGACY_PREFIX.'/'));
        }

        return null;
    }
}
