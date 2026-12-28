<?php

declare(strict_types=1);


// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
/**
 * Disposable checks for structured dependencies. Does not install or update SampleModule.
 * Usage: php Modules/AppManager/scripts/module-dependencies-test.php
 */

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\ModuleDependencies;
use Illuminate\Support\Collection;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Models\W3appDependency;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\ModulePackageManifest;

$passed = 0;
$failed = 0;

function line(string $label, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    fwrite(STDOUT, sprintf("[%s] %s%s\n", $ok ? 'OK' : 'FAIL', $label, $detail !== '' ? ' — '.$detail : ''));
}

function mod(string $slug, string $version, bool $enabled, array $deps = [], string $parent = '', array $errors = []): array
{
    return [
        'name' => $slug,
        'slug' => $slug,
        'title' => $slug,
        'version' => $version,
        'enabled' => $enabled,
        'parent' => $parent,
        'dependencies' => $deps,
        'declaration_errors' => $errors,
    ];
}

function dep(string $slug, string $type, ?string $min = null, ?string $max = null): array
{
    return [
        'slug' => $slug,
        'type' => $type,
        'minimum_version' => $min,
        'maximum_version' => $max,
        'title' => $slug,
    ];
}

$catalog = [
    mod('business-core', '2.4.0', true),
    mod('payment-gateway', '2.1.0', true, [dep('business-core', 'required', '1.0.0', '3.0.0')]),
    mod('crm', '1.0.0', false, [dep('business-core', 'required', '2.0.0', '2.5.0')]),
    mod('legacy-payment', '1.4.0', false),
    mod('reports', '1.0.0', true),
];

$solar = [
    'title' => 'SolarMitra',
    'slug' => 'solarmitra',
    'version' => '1.2.0',
    'parent' => 'business-core',
    'dependencies' => [
        dep('business-core', 'required', '1.0.0', '3.0.0'),
        dep('reports', 'optional'),
    ],
];

$install = ModuleDependencies::guard('install', $solar, ['catalog' => $catalog]);
line('install allows a satisfied required dependency and a present optional dependency', $install['errors'] === [], implode(' | ', $install['errors']));

$missing = $solar;
$missing['dependencies'][0]['slug'] = 'missing-core';
$missingReport = ModuleDependencies::guard('install', $missing, ['catalog' => $catalog]);
line('missing required blocks install', $missingReport['errors'] !== [] && str_contains($missingReport['errors'][0], 'missing-core'));

$disabledCore = $catalog;
$disabledCore[0]['enabled'] = false;
$disabledReport = ModuleDependencies::guard('activate', $solar, ['catalog' => $disabledCore]);
line('disabled required blocks activate', $disabledReport['errors'] !== [] && str_contains(implode(' ', $disabledReport['errors']), 'disabled'));

$low = $catalog;
$low[0]['version'] = '0.9.0';
$lowReport = ModuleDependencies::guard('install', $solar, ['catalog' => $low]);
line('version below minimum blocks', $lowReport['errors'] !== []);

$high = $catalog;
$high[0]['version'] = '3.1.0';
$highReport = ModuleDependencies::guard('install', $solar, ['catalog' => $high]);
line('version above maximum blocks', $highReport['errors'] !== []);

$optionalMissing = $solar;
$optionalMissing['dependencies'][1]['slug'] = 'advanced-reports';
$optionalReport = ModuleDependencies::guard('install', $optionalMissing, ['catalog' => $catalog]);
line('missing optional does not block', $optionalReport['errors'] === [] && $optionalReport['warnings'] !== []);

$withConflict = $solar;
$withConflict['dependencies'][] = dep('legacy-payment', 'conflict');
$conflict = ModuleDependencies::guard('install', $withConflict, ['catalog' => $catalog]);
line('disabled conflicting module blocks install', $conflict['errors'] !== []);
line('conflict message names both modules', str_contains(implode(' ', $conflict['errors']), 'legacy-payment'));

$rangedConflict = $solar;
$rangedConflict['dependencies'][] = dep('legacy-payment', 'conflict', '2.0.0', '3.0.0');
$rangedReport = ModuleDependencies::guard('install', $rangedConflict, ['catalog' => $catalog]);
line('conflict outside the declared range does not block', $rangedReport['errors'] === [], implode(' | ', $rangedReport['errors']));

$reverseConflict = $solar;
$reverseConflict['version'] = '1.2.0';
$reverseCatalog = $catalog;
$reverseCatalog[] = mod('other-app', '1.0.0', false, [dep('solarmitra', 'conflict', '1.0.0', '2.0.0')]);
$reverseConflictReport = ModuleDependencies::guard('install', $reverseConflict, ['catalog' => $reverseCatalog]);
line('installed module conflict blocks the incoming module', $reverseConflictReport['errors'] !== [] && str_contains(implode(' ', $reverseConflictReport['errors']), 'other-app'));

$noLegacy = $solar;
$noLegacy['dependencies'][] = dep('not-installed', 'conflict');
$clean = ModuleDependencies::guard('install', $noLegacy, ['catalog' => $catalog]);
line('absent conflict target does not block', $clean['errors'] === [], implode(' | ', $clean['errors']));

$reverse = [
    'title' => 'Business Core',
    'slug' => 'business-core',
    'version' => '2.4.0',
    'dependencies' => [],
];
$okUpdate = ModuleDependencies::guard('update', $reverse, ['catalog' => $catalog, 'version' => '2.4.0']);
line('update inside every dependent range is allowed', $okUpdate['errors'] === [], implode(' | ', $okUpdate['errors']));
$badUpdate = ModuleDependencies::guard('update', $reverse, ['catalog' => $catalog, 'version' => '2.6.0']);
line('update above a dependent maximum is blocked', $badUpdate['errors'] !== [] && str_contains(implode(' ', $badUpdate['errors']), 'crm'));

$deactivateCore = ModuleDependencies::guard('deactivate', $reverse, ['catalog' => array_merge($catalog, [$solar + ['enabled' => true, 'name' => 'solarmitra', 'title' => 'SolarMitra']])]);
line('active required dependent blocks deactivation', $deactivateCore['errors'] !== []);

$onlyDisabled = [
    mod('business-core', '2.4.0', true),
    mod('crm', '1.0.0', false, [dep('business-core', 'required', '2.0.0', '2.5.0')]),
];
$deactivateAllowed = ModuleDependencies::guard('deactivate', $reverse, ['catalog' => $onlyDisabled]);
line('disabled dependents do not block deactivation', $deactivateAllowed['errors'] === [], implode(' | ', $deactivateAllowed['errors']));

$deleteBlocked = ModuleDependencies::guard('delete', $reverse, ['catalog' => $onlyDisabled]);
line('disabled required dependent blocks deletion', $deleteBlocked['errors'] !== [] && str_contains(implode(' ', $deleteBlocked['errors']), 'crm'));

$parentCatalog = [
    mod('business-core', '2.0.0', true),
    mod('solarmitra', '1.0.0', true, [], 'business-core'),
];
$parentOff = ModuleDependencies::guard('deactivate', mod('business-core', '2.0.0', true), ['catalog' => $parentCatalog]);
line('active add-on blocks parent deactivation', $parentOff['errors'] !== [] && str_contains(implode(' ', $parentOff['errors']), 'parent'));

$chain = [
    mod('core-a', '1.0.0', true),
    mod('mid-b', '1.0.0', false, [dep('core-a', 'required')]),
    mod('top-c', '1.0.0', true, [dep('mid-b', 'required')]),
];
$transitive = ModuleDependencies::guard('deactivate', mod('core-a', '1.0.0', true), ['catalog' => $chain]);
line('transitive active requirement blocks deactivation', $transitive['errors'] !== [] && str_contains(implode(' ', $transitive['errors']), 'top-c'));

$optionalCycle = [
    'title' => 'A',
    'slug' => 'mod-a',
    'version' => '1.0.0',
    'dependencies' => [dep('mod-b', 'optional')],
];
$cycleCatalog = [mod('mod-b', '1.0.0', true, [dep('mod-a', 'optional')])];
$optionalGuard = ModuleDependencies::guard('install', $optionalCycle, ['catalog' => $cycleCatalog]);
line('optional dependencies do not create a mandatory cycle', $optionalGuard['errors'] === []);

$self = [
    'title' => 'A',
    'slug' => 'mod-a',
    'version' => '1.0.0',
    'dependencies' => [dep('mod-a', 'required')],
];
$selfRead = ModuleDependencies::readManifest($self);
line('self dependency is rejected', $selfRead['errors'] !== []);

$loop = [
    'title' => 'A',
    'slug' => 'mod-a',
    'version' => '1.0.0',
    'dependencies' => [dep('mod-b', 'required')],
];
$loopCatalog = [
    mod('mod-b', '1.0.0', true, [dep('mod-c', 'required')]),
    mod('mod-c', '1.0.0', true, [dep('mod-a', 'required')]),
];
$loopGuard = ModuleDependencies::guard('install', $loop, ['catalog' => $loopCatalog]);
line('three-module required cycle is blocked', $loopGuard['errors'] !== [] && str_contains(implode(' ', $loopGuard['errors']), 'Circular'));

$parentLoop = [
    'title' => 'A',
    'slug' => 'mod-a',
    'version' => '1.0.0',
    'parent' => 'mod-b',
    'dependencies' => [],
];
$parentLoopCatalog = [mod('mod-b', '1.0.0', true, [], 'mod-a')];
$parentLoopGuard = ModuleDependencies::guard('install', $parentLoop, ['catalog' => $parentLoopCatalog]);
line('circular parent relationship is blocked', $parentLoopGuard['errors'] !== [] && str_contains(implode(' ', $parentLoopGuard['errors']), 'Circular'));

$legacy = [
    'title' => 'Legacy',
    'slug' => 'legacy-app',
    'version' => '1.0.0',
    'requires' => ['business-core' => '>=1.0.0 <=3.0.0'],
];
$legacyRead = ModuleDependencies::readManifest($legacy);
line('legacy requires constraint is readable', ($legacyRead['source'] ?? '') === 'requires' && ($legacyRead['dependencies'][0]['minimum_version'] ?? '') === '1.0.0' && ($legacyRead['dependencies'][0]['maximum_version'] ?? '') === '3.0.0');

$both = $legacy;
$both['dependencies'] = [];
$bothRead = ModuleDependencies::readManifest($both);
line('dependencies array takes precedence over legacy requires', $bothRead['source'] === 'dependencies' && $bothRead['dependencies'] === []);

$bad = [
    'title' => 'Bad',
    'slug' => 'bad-app',
    'dependencies' => [['slug' => 'business-core', 'type' => 'required', 'minimum_version' => '>=1.0.0', 'maximum_version' => null]],
];
$badRead = ModuleDependencies::readManifest($bad);
line('symbolic constraint in dependencies is rejected', $badRead['errors'] !== []);

$dup = [
    'title' => 'Dup',
    'slug' => 'dup-app',
    'dependencies' => [
        dep('business-core', 'required', '1.0.0'),
        dep('business-core', 'conflict'),
    ],
];
$dupRead = ModuleDependencies::readManifest($dup);
line('duplicate slug is rejected', $dupRead['errors'] !== [] && count($dupRead['dependencies']) === 1);

$bounds = [
    'slug' => 'bounds-app',
    'title' => 'Bounds',
    'dependencies' => [dep('business-core', 'required', '3.0.0', '1.0.0')],
];
line('minimum above maximum is rejected', ModuleDependencies::readManifest($bounds)['errors'] !== []);

$ambiguous = [
    mod('one', '1.0.0', true),
    mod('one', '2.0.0', true),
];
$ambiguous['0'] = $ambiguous[0];
$need = [
    'title' => 'Need',
    'slug' => 'need-app',
    'version' => '1.0.0',
    'dependencies' => [dep('one', 'required')],
];
$ambiguousReport = ModuleDependencies::guard('install', $need, ['catalog' => [mod('one', '1.0.0', true), ['slug' => 'one', 'title' => 'Other', 'version' => '2.0.0', 'enabled' => true, 'parent' => '', 'dependencies' => []]]]);
line('ambiguous slug is not treated as a match', $ambiguousReport['errors'] !== [] && str_contains(implode(' ', $ambiguousReport['errors']), 'more than one'));

$package = [
    'title' => 'SolarMitra',
    'slug' => 'solarmitra',
    'version' => '1.0.0',
    'requires' => ['business-core' => '1.0.0'],
    'dependencies' => [dep('business-core', 'required', '1.0.0', '3.0.0')],
];
$api = [[
    'slug' => 'business-core',
    'title' => 'Business Core',
    'dependency_type' => 'R',
    'type' => 'required',
    'minimum_version' => '2.0.0',
    'maximum_version' => '2.5.0',
], [
    'slug' => 'legacy-payment',
    'title' => 'Legacy Payment',
    'dependency_type' => 'C',
    'type' => 'conflict',
    'minimum_version' => null,
    'maximum_version' => null,
]];
$reconciled = ModuleDependencies::reconcile($package, $api, 'business-core');
$merged = [];
foreach ($reconciled['manifest']['dependencies'] as $item) {
    $merged[$item['slug']] = $item;
}
line('reconcile keeps the stricter required range', ($merged['business-core']['minimum_version'] ?? '') === '2.0.0' && ($merged['business-core']['maximum_version'] ?? '') === '2.5.0');
line('reconcile keeps a conflict that only the API declared', isset($merged['legacy-payment']) && $merged['legacy-payment']['type'] === 'conflict');
line('reconcile does not read legacy requires twice', count($reconciled['manifest']['dependencies']) === 2);

$exact = ModuleDependencies::satisfies('2.0.0', '2.0.0', '2.0.0');
$belowExact = ModuleDependencies::satisfies('1.9.0', '2.0.0', '2.0.0');
line('equal bounds mean an exact version', $exact && ! $belowExact);
line('any version accepts a missing bound pair', ModuleDependencies::satisfies('9.9.9', null, null));
line('maximum-only rejects a higher version', ! ModuleDependencies::satisfies('3.0.0', null, '2.5.0') && ModuleDependencies::satisfies('2.5.0', null, '2.5.0'));

$baseManifest = [
    'name' => 'SolarMitra',
    'alias' => 'solarmitra',
    'title' => 'Wrong',
    'slug' => 'wrong-slug',
    'description' => 'Wrong',
    'keywords' => [],
    'priority' => 0,
    'version' => '0.9.0',
    'requires' => ['business-core' => '>=1.0.0'],
    'parent' => 'old-parent',
    'providers' => ['Modules\\SolarMitra\\App\\Providers\\SolarMitraServiceProvider'],
    'files' => [],
];
$zipPath = tempnam(sys_get_temp_dir(), 'w3dep').'.zip';
$zip = new ZipArchive;
$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('SolarMitra/module.json', json_encode($baseManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$zip->close();

$w3app = new W3app([
    'title' => 'SolarMitra',
    'slug' => 'solarmitra',
    'excerpt' => 'Excerpt',
    'type' => 'M',
]);
$w3app->setRelation('author', new W3appAuthor(['name' => 'W3itexperts', 'website' => 'https://w3cms.in']));
$w3app->setRelation('parent', new W3app(['slug' => 'business-core', 'title' => 'Business Core']));
$rows = new Collection;
foreach ([
    ['R', 'business-core', '1.0.0', '3.0.0'],
    ['O', 'advanced-reports', null, null],
    ['C', 'legacy-payment', null, null],
] as [$code, $slug, $min, $max]) {
    $row = new W3appDependency([
        'dependency_type' => $code,
        'minimum_version' => $min,
        'maximum_version' => $max,
    ]);
    $row->setRelation('dependencyW3app', new W3app(['slug' => $slug, 'title' => $slug]));
    $rows->push($row);
}
$w3app->setRelation('dependencies', $rows);
$version = new W3appVersion(['version' => '1.3.0']);

try {
    $result = ModulePackageManifest::correctPackagePath($zipPath, $w3app, $version);
    $out = new ZipArchive;
    $out->open($result['path']);
    $json = json_decode((string) $out->getFromName('SolarMitra/module.json'), true);
    $out->close();
    $types = array_column($json['dependencies'] ?? [], 'type');
    line('draft package writes required, optional, and conflict', $types === ['required', 'optional', 'conflict']);
    line('draft package keeps legacy requires instead of replacing it', ($json['requires']['business-core'] ?? '') === '>=1.0.0');
    $declared = array_column($json['dependencies'], 'slug');
    line('parent stays a separate slug while an explicit parent dependency is allowed', ($json['parent'] ?? '') === 'business-core' && $declared === ['business-core', 'advanced-reports', 'legacy-payment']);
    line('parent dependency can still be explicit', ($json['dependencies'][0]['slug'] ?? '') === 'business-core');
    line('framework name and providers stay intact', ($json['name'] ?? '') === 'SolarMitra' && ($json['providers'][0] ?? '') !== '');
    line('rewritten draft has a sha256 checksum and size', strlen($result['checksum']) === 64 && $result['size'] > 0);
    @unlink($result['path']);
} catch (Throwable $e) {
    line('draft package synchronization', false, $e->getMessage());
}
@unlink($zipPath);

$noParent = new W3app([
    'title' => 'SolarMitra',
    'slug' => 'solarmitra',
    'excerpt' => 'Excerpt',
    'type' => 'M',
]);
$noParent->setRelation('author', new W3appAuthor(['name' => 'W3itexperts']));
$noParent->setRelation('parent', null);
$noParent->setRelation('dependencies', new Collection);
$zipPath = tempnam(sys_get_temp_dir(), 'w3dep').'.zip';
$zip = new ZipArchive;
$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('SolarMitra/module.json', json_encode($baseManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
$zip->close();
try {
    $result = ModulePackageManifest::correctPackagePath($zipPath, $noParent, $version);
    $out = new ZipArchive;
    $out->open($result['path']);
    $json = json_decode((string) $out->getFromName('SolarMitra/module.json'), true);
    $out->close();
    line('missing parent is null and dependencies is an empty list', array_key_exists('parent', $json) && $json['parent'] === null && ($json['dependencies'] ?? null) === []);
    @unlink($result['path']);
} catch (Throwable $e) {
    line('empty dependency synchronization', false, $e->getMessage());
}
@unlink($zipPath);

fwrite(STDOUT, sprintf("Passed %d / %d\n", $passed, $passed + $failed));
exit($failed === 0 ? 0 : 1);
