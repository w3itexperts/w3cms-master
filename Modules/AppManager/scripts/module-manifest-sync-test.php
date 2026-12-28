<?php

declare(strict_types=1);


// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
/**
 * Disposable ZIP tests for ModulePackageManifest. Does not touch published packages.
 * Usage: php Modules/AppManager/scripts/module-manifest-sync-test.php
 */

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\ModulePackageManifest;
use Modules\AppManager\App\Support\MarketplaceApiPresenter;

$failed = 0;
$passed = 0;

function line(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    fwrite(STDOUT, sprintf("[%s] %s%s\n", $ok ? 'OK' : 'FAIL', $label, $detail !== '' ? ' — '.$detail : ''));
}

function makeZip(array $manifest, string $folder = 'SolarMitra', array $extraFiles = []): string
{
    $path = tempnam(sys_get_temp_dir(), 'w3modt').'.zip';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString($folder.'/module.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    $zip->addFromString($folder.'/src/keep.txt', 'keep-me');
    foreach ($extraFiles as $name => $body) {
        $zip->addFromString($name, $body);
    }
    $zip->close();

    return $path;
}

function readJson(string $zipPath, string $entry = 'SolarMitra/module.json'): array
{
    $zip = new ZipArchive;
    $zip->open($zipPath);
    $json = json_decode((string) $zip->getFromName($entry), true);
    $zip->close();

    return is_array($json) ? $json : [];
}

$baseManifest = [
    'name' => 'SolarMitra',
    'alias' => 'solarmitra',
    'title' => 'Wrong Title',
    'slug' => 'wrong-slug',
    'description' => 'Wrong description',
    'keywords' => [],
    'priority' => 0,
    'auto_update' => false,
    'version' => '0.9.0',
    'author' => 'Other',
    'author_uri' => 'https://example.com/',
    'plugin_uri' => 'https://legacy.example/plugin',
    'requires' => [],
    'requires_php' => '8.1',
    'required_w3cms_version' => '3.0',
    'parent' => '',
    'providers' => ['Modules\\SolarMitra\\App\\Providers\\SolarMitraServiceProvider'],
    'aliases' => [],
    'files' => [],
    'custom_flag' => 'keep-unknown',
];

$w3app = new W3app([
    'title' => 'SolarMitra - Solar Management Platform',
    'slug' => 'solarmitra-solar-management-platform',
    'excerpt' => 'A comprehensive solar energy business management platform.',
    'type' => 'M',
    'documentation_link' => 'https://w3cms.in',
    'demo_link' => 'https://demo.w3cms.in',
]);
$w3app->setRelation('author', new W3appAuthor([
    'name' => 'W3itexperts',
    'website' => 'https://w3cms.in',
]));
$version = new W3appVersion(['version' => '1.0.0']);

$src = makeZip($baseManifest);
try {
    $result = ModulePackageManifest::correctPackagePath($src, $w3app, $version);
    $json = readJson($result['path']);
    line('1 existing SolarMitra-like ZIP corrected', ($json['title'] ?? '') === $w3app->title && ($json['slug'] ?? '') === $w3app->slug);
    line('4 title mismatch corrected', ($json['title'] ?? '') === $w3app->title);
    line('5 slug mismatch corrected', ($json['slug'] ?? '') === $w3app->slug);
    line('6 description synced from excerpt', ($json['description'] ?? '') === $w3app->excerpt);
    line('7 version mismatch corrected to 1.0.0', ($json['version'] ?? '') === '1.0.0');
    line('8 module_uri set from W3App URL', ($json['module_uri'] ?? '') === 'https://w3cms.in');
    line('9 plugin_uri migrated (not conflicting with chosen module_uri)', ! array_key_exists('plugin_uri', $json) || $json['plugin_uri'] !== $json['module_uri']);
    line('10 name/alias preserved', ($json['name'] ?? '') === 'SolarMitra' && ($json['alias'] ?? '') === 'solarmitra');
    line('11 providers preserved', ($json['providers'][0] ?? '') === 'Modules\\SolarMitra\\App\\Providers\\SolarMitraServiceProvider');
    line('12 unknown keys preserved', ($json['custom_flag'] ?? '') === 'keep-unknown');
    line('13 ZIP integrity (checksum/size)', $result['size'] > 0 && strlen($result['checksum']) === 64 && is_file($result['path']));
    $keep = false;
    $z = new ZipArchive;
    $z->open($result['path']);
    $keep = $z->locateName('SolarMitra/src/keep.txt') !== false;
    $z->close();
    line('13b unrelated files preserved', $keep);
    @unlink($result['path']);
} catch (Throwable $e) {
    line('1-13 correction run', false, $e->getMessage());
}
@unlink($src);

$missingTitle = $baseManifest;
unset($missingTitle['title']);
$src = makeZip($missingTitle);
try {
    $result = ModulePackageManifest::correctPackagePath($src, $w3app, $version);
    $json = readJson($result['path']);
    line('2 missing title filled', ($json['title'] ?? '') === $w3app->title);
    @unlink($result['path']);
} catch (Throwable $e) {
    line('2 missing title filled', false, $e->getMessage());
}
@unlink($src);

$missingSlug = $baseManifest;
unset($missingSlug['slug']);
$src = makeZip($missingSlug);
try {
    $result = ModulePackageManifest::correctPackagePath($src, $w3app, $version);
    $json = readJson($result['path']);
    line('3 missing slug filled', ($json['slug'] ?? '') === $w3app->slug);
    @unlink($result['path']);
} catch (Throwable $e) {
    line('3 missing slug filled', false, $e->getMessage());
}
@unlink($src);

$legacy = $baseManifest;
unset($legacy['module_uri']);
$legacy['plugin_uri'] = 'https://legacy.example/plugin';
$w3appNoUrl = new W3app([
    'title' => $w3app->title,
    'slug' => $w3app->slug,
    'excerpt' => $w3app->excerpt,
    'type' => 'M',
]);
$w3appNoUrl->setRelation('author', $w3app->author);
$src = makeZip($legacy);
try {
    $result = ModulePackageManifest::correctPackagePath($src, $w3appNoUrl, $version);
    $json = readJson($result['path']);
    line('9b plugin_uri copied to module_uri', ($json['module_uri'] ?? '') === 'https://legacy.example/plugin' && ! isset($json['plugin_uri']));
    @unlink($result['path']);
} catch (Throwable $e) {
    line('9b plugin_uri copied to module_uri', false, $e->getMessage());
}
@unlink($src);

$conflict = $baseManifest;
$conflict['module_uri'] = 'https://w3cms.in';
$conflict['plugin_uri'] = 'https://other.example/plugin';
$src = makeZip($conflict);
try {
    $result = ModulePackageManifest::correctPackagePath($src, $w3app, $version);
    $json = readJson($result['path']);
    line('9c conflicting URIs kept', ($json['module_uri'] ?? '') === 'https://w3cms.in' && ($json['plugin_uri'] ?? '') === 'https://other.example/plugin');
    @unlink($result['path']);
} catch (Throwable $e) {
    line('9c conflicting URIs kept', false, $e->getMessage());
}
@unlink($src);

$badName = $baseManifest;
$badName['name'] = 'OtherModule';
$src = makeZip($badName);
try {
    ModulePackageManifest::correctPackagePath($src, $w3app, $version);
    line('10b name/folder mismatch rejected', false, 'should have thrown');
} catch (Illuminate\Validation\ValidationException $e) {
    line('10b name/folder mismatch rejected', true);
} catch (Throwable $e) {
    line('10b name/folder mismatch rejected', false, $e->getMessage());
}
@unlink($src);

$src = makeZip($baseManifest, 'SolarMitra');
try {
    ModulePackageManifest::isModuleType('T') === false && ModulePackageManifest::isModuleType('M') === true
        ? line('16 theme type skipped by helper', true)
        : line('16 theme type skipped by helper', false);
} finally {
    @unlink($src);
}

$src = makeZip(array_merge($baseManifest, ['title' => $w3app->title, 'slug' => $w3app->slug, 'version' => '1.0.0', 'description' => $w3app->excerpt]));
$result = ModulePackageManifest::correctPackagePath($src, $w3app, $version);
$fake = new W3app(['slug' => 'solarmitra-solar-management-platform']);
$fake->setRelation('publishedVersion', new W3appVersion([
    'version' => '1.0.0',
    'package_file' => $result['path'],
]));
$read = (static function (W3app $app) {
    $version = $app->publishedVersion;
    $path = $version->package_file;
    $zip = new ZipArchive;
    $zip->open($path);
    $found = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
        if (substr_count($entry, '/') === 1 && str_ends_with($entry, '/module.json')) {
            $json = json_decode((string) $zip->getFromIndex($i), true);
            $found = (string) ($json['version'] ?? '');
            break;
        }
    }
    $zip->close();

    return $found;
})($fake);
line('17 ZIP module_versions source is 1.0.0', $read === '1.0.0');
@unlink($result['path']);
@unlink($src);

$versionForm = new W3appVersion([
    'version' => '1.2.0',
    'minimum_php_version' => '8.2',
    'minimum_w3cms_version' => '3.1.0',
]);
$src = makeZip($baseManifest);
try {
    $result = ModulePackageManifest::correctPackagePath($src, $w3app, $versionForm);
    $json = readJson($result['path']);
    line('18 form version 1.2.0 written into ZIP', ($json['version'] ?? '') === '1.2.0');
    line('19 requires_php synced from version form', ($json['requires_php'] ?? '') === '8.2');
    line('20 required_w3cms_version synced from version form', ($json['required_w3cms_version'] ?? '') === '3.1.0');
    line('21 name still not rewritten', ($json['name'] ?? '') === 'SolarMitra');
    @unlink($result['path']);
} catch (Throwable $e) {
    line('18-21 form values written into ZIP', false, $e->getMessage());
}
@unlink($src);

fwrite(STDOUT, sprintf("Passed %d / %d\n", $passed, $passed + $failed));
exit($failed === 0 ? 0 : 1);
