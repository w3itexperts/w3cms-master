<?php

namespace Modules\AppManager\App\Support;

use App\Support\ModuleDependencies;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appVersion;
use ZipArchive;

class ModulePackageManifest
{
    public const JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;

    /**
     * Canonical key order for rewritten manifests. Unknown keys are appended.
     *
     * @var list<string>
     */
    private const KNOWN_KEYS = [
        'name',
        'alias',
        'title',
        'slug',
        'description',
        'keywords',
        'priority',
        'auto_update',
        'version',
        'author',
        'author_uri',
        'module_uri',
        'requires',
        'requires_php',
        'required_w3cms_version',
        'parent',
        'dependencies',
        'providers',
        'aliases',
        'files',
    ];

    /**
     * @return array{path: string, checksum: string, size: int, notes: list<string>, manifest: array<string, mixed>}
     */
    public static function correctUploadedPackage(UploadedFile $file, W3app $w3app, W3appVersion $version): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'package_file' => ['The package file could not be read.'],
            ]);
        }

        $source = $file->getRealPath() ?: $file->getPathname();
        if (! is_string($source) || ! is_file($source)) {
            throw ValidationException::withMessages([
                'package_file' => ['The package file could not be read.'],
            ]);
        }

        return self::correctPackagePath($source, $w3app, $version);
    }

    /**
     * @return array{path: string, checksum: string, size: int, notes: list<string>, manifest: array<string, mixed>}
     */
    public static function correctPackagePath(string $sourcePath, W3app $w3app, W3appVersion $version): array
    {
        $zip = new ZipArchive;
        if ($zip->open($sourcePath) !== true) {
            throw ValidationException::withMessages([
                'package_file' => ['Unable to open the module zip file.'],
            ]);
        }

        try {
            self::assertSafeEntries($zip);
            [$entry, $folder] = self::locateModuleJson($zip);
            $raw = $zip->getFromName($entry);
            if ($raw === false || trim((string) $raw) === '') {
                throw ValidationException::withMessages([
                    'package_file' => ['Invalid module package: module.json not found.'],
                ]);
            }
            $manifest = json_decode((string) $raw, true);
            if (! is_array($manifest)) {
                throw ValidationException::withMessages([
                    'package_file' => ['Invalid module package: invalid module.json.'],
                ]);
            }

            self::assertPreservedIdentity($manifest, $folder);
            self::assertPackageBelongsToApp($manifest, $folder, $w3app, $version);
            [$manifest, $notes] = self::synchronizeMarketplaceFields($manifest, $w3app, $version);

            $encoded = json_encode($manifest, self::JSON_FLAGS);
            if ($encoded === false) {
                throw ValidationException::withMessages([
                    'package_file' => ['Invalid module package: invalid module.json.'],
                ]);
            }

            $temp = self::rebuildZip($zip, $entry, $encoded."\n");
        } finally {
            $zip->close();
        }

        self::assertCorrectedZip($temp, $entry, (string) ($manifest['version'] ?? ''));

        $size = (int) filesize($temp);
        $checksum = (string) hash_file('sha256', $temp);

        return [
            'path' => $temp,
            'checksum' => $checksum,
            'size' => $size,
            'notes' => $notes,
            'manifest' => $manifest,
        ];
    }

    public static function isModuleType(?string $type): bool
    {
        return in_array(strtoupper((string) $type), ['M', 'P'], true);
    }

    /**
     * @throws ValidationException
     */
    private static function assertSafeEntries(ZipArchive $zip): void
    {
        if ($zip->numFiles < 1) {
            throw ValidationException::withMessages([
                'package_file' => ['The package contains no files.'],
            ]);
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if ($entry === '' || str_contains($entry, '..') || str_starts_with($entry, '/') || preg_match('/^[A-Za-z]:/', $entry)) {
                throw ValidationException::withMessages([
                    'package_file' => ['Invalid module zip file.'],
                ]);
            }
        }
    }

    /**
     * @return array{0: string, 1: string} [entry path, root folder]
     */
    private static function locateModuleJson(ZipArchive $zip): array
    {
        $folder = explode('/', trim(str_replace('\\', '/', (string) $zip->getNameIndex(0)), '/'))[0] ?? '';
        if ($folder === '' || ! preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.\-]*$/', $folder)) {
            throw ValidationException::withMessages([
                'package_file' => ['Invalid module folder name in the package.'],
            ]);
        }

        // Every entry must sit inside the module's own top folder.
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if ($entry !== $folder.'/' && ! str_starts_with($entry, $folder.'/')) {
                throw ValidationException::withMessages([
                    'package_file' => ['Invalid module package: every file must be inside the "'.$folder.'" folder. Found "'.mb_substr($entry, 0, 80).'" outside it.'],
                ]);
            }
        }

        $want = $folder.'/module.json';
        if ($zip->locateName($want) !== false) {
            return [$want, $folder];
        }

        throw ValidationException::withMessages([
            'package_file' => ['Invalid module package: module.json not found. It must be at '.$want.'.'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private static function assertPreservedIdentity(array $manifest, string $folder): void
    {
        $name = trim((string) ($manifest['name'] ?? ''));
        $alias = trim((string) ($manifest['alias'] ?? ''));
        $providers = $manifest['providers'] ?? null;

        if ($name === '') {
            throw ValidationException::withMessages([
                'package_file' => ['module.json is missing the Nwidart name field.'],
            ]);
        }
        if ($name !== $folder) {
            throw ValidationException::withMessages([
                'package_file' => ['module.json name "'.$name.'" must match the package folder "'.$folder.'". The identity was not rewritten.'],
            ]);
        }
        if ($alias === '' || ! preg_match('/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', $alias)) {
            throw ValidationException::withMessages([
                'package_file' => ['module.json is missing a valid Nwidart alias.'],
            ]);
        }
        if (! is_array($providers) || $providers === []) {
            throw ValidationException::withMessages([
                'package_file' => ['module.json must declare at least one service provider.'],
            ]);
        }
        foreach ($providers as $provider) {
            if (! is_string($provider) || trim($provider) === '') {
                throw ValidationException::withMessages([
                    'package_file' => ['module.json providers must be non-empty class names.'],
                ]);
            }
        }

        self::assertOptionalArray($manifest, 'keywords');
        self::assertOptionalArray($manifest, 'requires');
        self::assertOptionalArray($manifest, 'dependencies');
        self::assertOptionalArray($manifest, 'aliases');
        self::assertOptionalArray($manifest, 'files');

        if (array_key_exists('priority', $manifest) && ! is_numeric($manifest['priority'])) {
            throw ValidationException::withMessages([
                'package_file' => ['module.json priority must be numeric.'],
            ]);
        }
        if (array_key_exists('auto_update', $manifest) && ! is_bool($manifest['auto_update']) && ! in_array($manifest['auto_update'], [0, 1, '0', '1'], true)) {
            throw ValidationException::withMessages([
                'package_file' => ['module.json auto_update must be a boolean.'],
            ]);
        }

        foreach (['requires_php', 'required_w3cms_version'] as $reqKey) {
            if (! array_key_exists($reqKey, $manifest) || $manifest[$reqKey] === null || $manifest[$reqKey] === '') {
                continue;
            }
            $req = trim((string) $manifest[$reqKey]);
            if (! preg_match('/^\d+(\.\d+)*$/', $req)) {
                throw ValidationException::withMessages([
                    'package_file' => ['module.json '.$reqKey.' may only contain numbers and dots.'],
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private static function assertOptionalArray(array $manifest, string $key): void
    {
        if (array_key_exists($key, $manifest) && $manifest[$key] !== null && ! is_array($manifest[$key])) {
            throw ValidationException::withMessages([
                'package_file' => ['module.json '.$key.' must be an array.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private static function synchronizeMarketplaceFields(array $manifest, W3app $w3app, W3appVersion $version): array
    {
        $notes = [];
        $w3app->loadMissing('author');
        $author = $w3app->author;

        $title = trim((string) $w3app->title);
        $slug = trim((string) $w3app->slug);
        $excerpt = trim((string) ($w3app->excerpt ?? ''));
        $intendedVersion = trim((string) $version->version);
        if ($intendedVersion === '') {
            $intendedVersion = '1.0.0';
        }

        if ($title === '' || $slug === '') {
            throw ValidationException::withMessages([
                'package_file' => ['The W3App title and slug are required before a module package can be synchronized.'],
            ]);
        }

        $notes = array_merge($notes, self::noteIfDifferent($manifest, 'title', $title, 'title'));
        $manifest['title'] = $title;

        $notes = array_merge($notes, self::noteIfDifferent($manifest, 'slug', $slug, 'slug'));
        $manifest['slug'] = $slug;

        if ($excerpt !== '') {
            $notes = array_merge($notes, self::noteIfDifferent($manifest, 'description', $excerpt, 'description (from excerpt)'));
            $manifest['description'] = $excerpt;
        } elseif (! array_key_exists('description', $manifest) || trim((string) $manifest['description']) === '') {
            $manifest['description'] = '';
            $notes[] = 'Set module.json description from the W3App excerpt.';
        }

        $notes = array_merge($notes, self::noteIfDifferent($manifest, 'version', $intendedVersion, 'version'));
        $manifest['version'] = $intendedVersion;

        $php = trim((string) ($version->minimum_php_version ?? ''));
        if ($php !== '') {
            $notes = array_merge($notes, self::noteIfDifferent($manifest, 'requires_php', $php, 'requires_php'));
            $manifest['requires_php'] = $php;
        }
        $w3cms = trim((string) ($version->minimum_w3cms_version ?? ''));
        if ($w3cms !== '') {
            $notes = array_merge($notes, self::noteIfDifferent($manifest, 'required_w3cms_version', $w3cms, 'required_w3cms_version'));
            $manifest['required_w3cms_version'] = $w3cms;
        }

        $parentSlug = self::parentSlug($w3app);
        $currentParent = array_key_exists('parent', $manifest) && $manifest['parent'] !== null
            ? trim((string) $manifest['parent'])
            : '';
        if ($currentParent !== $parentSlug) {
            $notes[] = $parentSlug === ''
                ? 'Cleared module.json parent because this W3App has no parent.'
                : 'Set module.json parent to the parent marketplace slug.';
        }
        $manifest['parent'] = $parentSlug === '' ? null : $parentSlug;

        if ($w3app->getKey() || $w3app->relationLoaded('dependencies')) {
            $dependencies = self::dependencyDeclarations($w3app);
            $currentDependencies = $manifest['dependencies'] ?? null;
            if (json_encode($currentDependencies) !== json_encode($dependencies)) {
                $notes[] = 'Set module.json dependencies from the W3App dependency records.';
            }
            $manifest['dependencies'] = $dependencies;
        }

        $authorName = trim((string) ($author?->name ?? ''));
        if ($authorName !== '') {
            $notes = array_merge($notes, self::noteIfDifferent($manifest, 'author', $authorName, 'author'));
            $manifest['author'] = $authorName;
        }

        $authorUri = self::validHttpUrl($author?->website ?? null);
        if ($authorUri !== null) {
            $notes = array_merge($notes, self::noteIfDifferent($manifest, 'author_uri', $authorUri, 'author_uri'));
            $manifest['author_uri'] = $authorUri;
        }

        [$manifest, $uriNotes] = self::migrateModuleUri($manifest, $w3app);
        $notes = array_merge($notes, $uriNotes);

        if (! array_key_exists('keywords', $manifest) || ! is_array($manifest['keywords'])) {
            $manifest['keywords'] = [];
        }
        if (! array_key_exists('priority', $manifest)) {
            $manifest['priority'] = 0;
        }
        if (! array_key_exists('auto_update', $manifest)) {
            $manifest['auto_update'] = false;
        }
        if (! array_key_exists('parent', $manifest)) {
            $manifest['parent'] = null;
        }
        if (! array_key_exists('aliases', $manifest) || ! is_array($manifest['aliases'])) {
            $manifest['aliases'] = [];
        }
        if (! array_key_exists('files', $manifest) || ! is_array($manifest['files'])) {
            $manifest['files'] = [];
        }

        return [self::orderKeys($manifest), $notes];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private static function migrateModuleUri(array $manifest, W3app $w3app): array
    {
        $notes = [];
        $preferred = self::validHttpUrl($w3app->documentation_link)
            ?? self::validHttpUrl($w3app->demo_link);
        $existingModule = self::validHttpUrl($manifest['module_uri'] ?? null);
        $legacyPlugin = self::validHttpUrl($manifest['plugin_uri'] ?? null);

        if ($preferred !== null) {
            if ($existingModule !== null && $existingModule !== $preferred) {
                $notes[] = 'Kept existing module.json module_uri (did not overwrite with the W3App URL).';
            } else {
                $notes = array_merge($notes, self::noteIfDifferent($manifest, 'module_uri', $preferred, 'module_uri'));
                $manifest['module_uri'] = $preferred;
            }
        } elseif ($existingModule === null && $legacyPlugin !== null) {
            $manifest['module_uri'] = $legacyPlugin;
            $notes[] = 'Migrated plugin_uri to module_uri.';
        }

        if (array_key_exists('plugin_uri', $manifest)) {
            $plugin = self::validHttpUrl($manifest['plugin_uri']);
            $moduleUri = self::validHttpUrl($manifest['module_uri'] ?? null);
            if ($plugin !== null && $moduleUri !== null && $plugin !== $moduleUri) {
                $notes[] = 'Kept both plugin_uri and module_uri because the values differ.';
            } else {
                unset($manifest['plugin_uri']);
                if ($plugin !== null) {
                    $notes[] = 'Removed plugin_uri after compatibility migration.';
                }
            }
        }

        return [$manifest, $notes];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return list<string>
     */
    /**
     * Rewrite stored draft packages after metadata changes. Published packages are left unchanged.
     *
     * @return array{updated: int, skipped_published: int}
     */
    public static function syncDraftPackages(W3app $w3app, ?W3appVersion $current = null): array
    {
        $result = ['updated' => 0, 'skipped_published' => 0];
        if (! $w3app->getKey() || ! self::isModuleType($w3app->type)) {
            return $result;
        }

        $w3app->load(['author', 'parent', 'dependencies.dependencyW3app', 'versions']);
        foreach ($w3app->versions as $version) {
            if ($current && (int) $current->getKey() === (int) $version->getKey()) {
                $version = $current;
            }
            if (! filled($version->package_file)) {
                continue;
            }
            $storedStatus = $version->exists
                ? (int) $version->getOriginal('release_status')
                : (int) $version->release_status;
            if ($storedStatus === 1) {
                $result['skipped_published']++;
                continue;
            }
            $path = W3appStorage::absolutePath((string) $version->package_file);
            if (! $path) {
                continue;
            }
            $corrected = self::correctPackagePath($path, $w3app, $version);
            $stored = self::storeCorrectedPackage($corrected['path'], W3appStorage::packagesDir((int) $w3app->id));
            $previous = $version->package_file;
            $version->package_file = $stored;
            $version->package_size = $corrected['size'];
            $version->checksum = $corrected['checksum'];
            $version->save();
            if ($previous && $previous !== $stored) {
                W3appStorage::delete($previous);
            }
            $result['updated']++;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private static function assertPackageBelongsToApp(array $manifest, string $folder, W3app $w3app, W3appVersion $version): void
    {
        $uploadedSlug = trim((string) ($manifest['slug'] ?? ''));
        if ($uploadedSlug !== '' && $w3app->getKey()) {
            $ownedByOther = W3app::query()
                ->where('slug', $uploadedSlug)
                ->where('id', '!=', $w3app->id)
                ->exists();
            if ($ownedByOther) {
                throw ValidationException::withMessages([
                    'package_file' => ['This package belongs to another module (slug '.$uploadedSlug.') and was not converted.'],
                ]);
            }
        }

        $existingName = self::storedPackageModuleName($version);
        $name = trim((string) ($manifest['name'] ?? $folder));
        if ($existingName !== '' && $name !== '' && $existingName !== $name) {
            throw ValidationException::withMessages([
                'package_file' => ['This package is the module "'.$name.'", which does not match the module "'.$existingName.'" already stored for this W3App.'],
            ]);
        }
    }

    private static function storedPackageModuleName(W3appVersion $version): string
    {
        $path = W3appStorage::absolutePath((string) $version->package_file);
        if (! $path) {
            return '';
        }
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return '';
        }
        $name = '';
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (substr_count($entry, '/') === 1 && str_ends_with($entry, '/module.json')) {
                    $json = json_decode((string) $zip->getFromIndex($i), true);
                    $name = is_array($json) ? trim((string) ($json['name'] ?? '')) : '';
                    break;
                }
            }
        } finally {
            $zip->close();
        }

        return $name;
    }

    private static function parentSlug(W3app $w3app): string
    {
        if (! $w3app->getKey() && ! $w3app->relationLoaded('parent')) {
            return '';
        }
        $w3app->loadMissing('parent');

        return trim((string) ($w3app->parent?->slug ?? ''));
    }

    /**
     * Required, optional, and conflict rows. Parent is not copied into this list.
     *
     * @return list<array{slug: string, type: string, minimum_version: ?string, maximum_version: ?string}>
     */
    private static function dependencyDeclarations(W3app $w3app): array
    {
        $w3app->loadMissing('dependencies.dependencyW3app');
        $items = [];
        $seen = [];
        foreach ($w3app->dependencies as $dep) {
            $type = ModuleDependencies::typeFromCode((string) $dep->dependency_type);
            $slug = trim((string) ($dep->dependencyW3app?->slug ?? ''));
            if ($type === null || $slug === '' || ! ModuleDependencies::isSlug($slug)) {
                throw ValidationException::withMessages([
                    'dependencies' => ['A saved dependency is missing a readable type or an exact marketplace slug.'],
                ]);
            }
            if (isset($seen[$slug])) {
                throw ValidationException::withMessages([
                    'dependencies' => ['Dependency '.$slug.' is declared more than once.'],
                ]);
            }
            $min = ModuleDependencies::parseVersion($dep->minimum_version);
            $max = ModuleDependencies::parseVersion($dep->maximum_version);
            if ($min['error'] || $max['error']) {
                throw ValidationException::withMessages([
                    'dependencies' => [$min['error'] ?: $max['error']],
                ]);
            }
            if ($min['value'] !== null && $max['value'] !== null && version_compare($min['value'], $max['value'], '>')) {
                throw ValidationException::withMessages([
                    'dependencies' => ['Dependency '.$slug.' has a minimum version above its maximum version.'],
                ]);
            }
            if ($slug === trim((string) $w3app->slug)) {
                throw ValidationException::withMessages([
                    'dependencies' => ['A module cannot depend on itself.'],
                ]);
            }
            $seen[$slug] = $type;
            $items[] = [
                'slug' => $slug,
                'type' => $type,
                'minimum_version' => $min['value'],
                'maximum_version' => $max['value'],
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return list<string>
     */
    private static function noteIfDifferent(array $manifest, string $key, string $next, string $label): array
    {
        $current = array_key_exists($key, $manifest) ? trim((string) $manifest[$key]) : '';
        if ($current === $next) {
            return [];
        }
        if ($current === '') {
            return ['Set module.json '.$label.' to match the W3App record.'];
        }

        return ['Corrected module.json '.$label.' from "'.$current.'" to "'.$next.'".'];
    }

    private static function validHttpUrl(mixed $value): ?string
    {
        $url = trim((string) $value);
        if ($url === '') {
            return null;
        }
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        return $url;
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array<string, mixed>
     */
    private static function orderKeys(array $manifest): array
    {
        $ordered = [];
        foreach (self::KNOWN_KEYS as $key) {
            if (array_key_exists($key, $manifest)) {
                $ordered[$key] = $manifest[$key];
            }
        }
        foreach ($manifest as $key => $value) {
            if (! array_key_exists($key, $ordered)) {
                $ordered[$key] = $value;
            }
        }

        return $ordered;
    }

    private static function rebuildZip(ZipArchive $source, string $jsonEntry, string $jsonBody): string
    {
        $temp = tempnam(sys_get_temp_dir(), 'w3modpkg');
        if ($temp === false) {
            throw ValidationException::withMessages([
                'package_file' => ['Could not create a temporary package file.'],
            ]);
        }
        $target = $temp.'.zip';
        @unlink($temp);

        $out = new ZipArchive;
        if ($out->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($target);
            throw ValidationException::withMessages([
                'package_file' => ['Could not rebuild the module package.'],
            ]);
        }

        try {
            for ($i = 0; $i < $source->numFiles; $i++) {
                $name = str_replace('\\', '/', (string) $source->getNameIndex($i));
                if ($name === '' || $name === $jsonEntry) {
                    continue;
                }
                if (str_ends_with($name, '/')) {
                    $out->addEmptyDir(rtrim($name, '/'));
                    continue;
                }
                $contents = $source->getFromIndex($i);
                if ($contents === false) {
                    throw ValidationException::withMessages([
                        'package_file' => ['Could not copy package file '.$name.'.'],
                    ]);
                }
                $out->addFromString($name, $contents);
            }
            $out->addFromString($jsonEntry, $jsonBody);
        } catch (ValidationException $e) {
            $out->close();
            @unlink($target);
            throw $e;
        }

        $out->close();

        return $target;
    }

    private static function assertCorrectedZip(string $path, string $jsonEntry, string $expectedVersion): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            @unlink($path);
            throw ValidationException::withMessages([
                'package_file' => ['The corrected package failed integrity checks.'],
            ]);
        }

        try {
            self::assertSafeEntries($zip);
            $raw = $zip->getFromName($jsonEntry);
            $json = json_decode((string) $raw, true);
            if (! is_array($json) || trim((string) ($json['version'] ?? '')) !== $expectedVersion) {
                throw ValidationException::withMessages([
                    'package_file' => ['The corrected package failed integrity checks.'],
                ]);
            }
        } catch (ValidationException $e) {
            $zip->close();
            @unlink($path);
            throw $e;
        }

        $zip->close();
    }

    public static function storeCorrectedPackage(string $tempZip, string $relativeDir, string $basename = 'package'): string
    {
        $stored = W3appStorage::storeLocalFile($tempZip, $relativeDir, $basename, 'zip');
        if ($stored === '') {
            @unlink($tempZip);
            throw ValidationException::withMessages([
                'package_file' => ['Could not store the corrected module package.'],
            ]);
        }

        return $stored;
    }
}
