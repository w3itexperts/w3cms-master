<?php

namespace App\Support;

use Nwidart\Modules\Facades\Module;

/**
 * W3CMS marketplace dependency reader and lifecycle checks.
 *
 * Official declarations live in module.json "dependencies".
 * A legacy "requires" map is read only when "dependencies" is absent.
 * This nwidart release does not use "requires" for load order; that key is left untouched.
 */
class ModuleDependencies
{
    public const REQUIRED = 'required';

    public const OPTIONAL = 'optional';

    public const CONFLICT = 'conflict';

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return [self::REQUIRED, self::OPTIONAL, self::CONFLICT];
    }

    public static function typeFromCode(?string $code): ?string
    {
        return match (strtoupper(trim((string) $code))) {
            'R', 'REQUIRED' => self::REQUIRED,
            'O', 'OPTIONAL' => self::OPTIONAL,
            'C', 'CONFLICT' => self::CONFLICT,
            default => null,
        };
    }

    public static function isSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
    }

    public static function isVersion(string $version): bool
    {
        return (bool) preg_match('/^\d+(?:\.\d+){1,3}(?:[-.][0-9A-Za-z]+)*$/', $version);
    }

    /**
     * @return array{value: ?string, error: ?string}
     */
    public static function parseVersion(mixed $value): array
    {
        if ($value === null) {
            return ['value' => null, 'error' => null];
        }
        $value = trim((string) $value);
        if ($value === '') {
            return ['value' => null, 'error' => null];
        }
        if (! self::isVersion($value)) {
            return ['value' => null, 'error' => __('Version :version is not a valid version.', ['version' => $value])];
        }

        return ['value' => $value, 'error' => null];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array{dependencies: list<array<string, mixed>>, errors: list<string>, source: string}
     */
    public static function readManifest(array $manifest): array
    {
        $selfSlug = trim((string) ($manifest['slug'] ?? ''));
        $selfTitle = self::titleFrom($manifest, $selfSlug);

        if (array_key_exists('dependencies', $manifest)) {
            $parsed = self::parseDependencyList($manifest['dependencies'], $selfSlug, $selfTitle);

            return [
                'dependencies' => $parsed['dependencies'],
                'errors' => $parsed['errors'],
                'source' => 'dependencies',
            ];
        }

        if (array_key_exists('requires', $manifest)) {
            $parsed = self::parseLegacyRequires($manifest['requires'], $selfSlug, $selfTitle);

            return [
                'dependencies' => $parsed['dependencies'],
                'errors' => $parsed['errors'],
                'source' => 'requires',
            ];
        }

        return ['dependencies' => [], 'errors' => [], 'source' => 'none'];
    }

    /**
     * Merge a package manifest with one marketplace detail payload.
     * Required bounds are intersected. Conflict ranges are widened when they overlap.
     * A required declaration is kept when the other source only marks the same slug optional.
     * Required and conflict on the same slug are rejected instead of dropping either rule.
     *
     * @param  array<string, mixed>  $manifest
     * @param  list<mixed>  $apiDependencies
     * @return array{manifest: array<string, mixed>, errors: list<string>}
     */
    public static function reconcile(array $manifest, array $apiDependencies, mixed $apiParent = null): array
    {
        $read = self::readManifest($manifest);
        $selfSlug = trim((string) ($manifest['slug'] ?? ''));
        $apiParsed = self::parseDependencyList($apiDependencies, $selfSlug, self::titleFrom($manifest, $selfSlug));
        $errors = array_values(array_unique(array_merge($read['errors'], $apiParsed['errors'])));
        $merged = self::mergeLists($read['dependencies'], $apiParsed['dependencies'], $errors);

        $manifest['dependencies'] = $merged;
        $packageParent = self::parentOf($manifest);
        $apiParentSlug = trim((string) $apiParent);
        if ($packageParent !== '' && $apiParentSlug !== '' && $packageParent !== $apiParentSlug) {
            $errors[] = __('The package parent ":package" and the marketplace parent ":api" do not match.', [
                'package' => $packageParent,
                'api' => $apiParentSlug,
            ]);
        } elseif ($packageParent === '' && $apiParentSlug !== '') {
            $manifest['parent'] = $apiParentSlug;
        }

        return ['manifest' => $manifest, 'errors' => array_values(array_unique($errors))];
    }

    /**
     * @param  array<string, list<string>>  $graph
     * @return list<string>|null
     */
    public static function cyclePath(array $graph, string $start): ?array
    {
        $start = trim($start);
        if ($start === '') {
            return null;
        }

        $found = null;
        $visiting = [];
        $visited = [];
        $stack = [];
        $walk = function (string $node) use (&$walk, &$visiting, &$visited, &$stack, &$found, $graph, $start): void {
            if ($found !== null) {
                return;
            }
            if (isset($visiting[$node])) {
                $index = array_search($node, $stack, true);
                $cycle = array_slice($stack, $index === false ? 0 : $index);
                $cycle[] = $node;
                if (in_array($start, $cycle, true)) {
                    $found = $cycle;
                }

                return;
            }
            if (isset($visited[$node])) {
                return;
            }
            $visiting[$node] = true;
            $stack[] = $node;
            foreach ($graph[$node] ?? [] as $next) {
                if (is_string($next) && $next !== '') {
                    $walk($next);
                }
            }
            array_pop($stack);
            unset($visiting[$node]);
            $visited[$node] = true;
        };
        $walk($start);

        return $found;
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array{catalog?: list<array<string, mixed>>, version?: string}  $options
     * @return array{errors: list<string>, warnings: list<string>, rows: list<array<string, mixed>>}
     */
    public static function guard(string $operation, array $manifest, array $options = []): array
    {
        $catalog = array_key_exists('catalog', $options) ? $options['catalog'] : self::installedCatalog();
        $read = self::readManifest($manifest);
        $errors = $read['errors'];
        $warnings = [];
        $deps = $read['dependencies'];
        $selfSlug = trim((string) ($manifest['slug'] ?? ''));
        $selfTitle = self::titleFrom($manifest, $selfSlug);
        $version = array_key_exists('version', $options)
            ? trim((string) $options['version'])
            : trim((string) ($manifest['version'] ?? ''));
        $parent = self::parentOf($manifest);

        if (in_array($operation, ['install', 'activate', 'update'], true)) {
            if ($selfSlug !== '' && $parent === $selfSlug) {
                $errors[] = __(':title (:slug) cannot use itself as its parent.', [
                    'title' => $selfTitle,
                    'slug' => $selfSlug,
                ]);
            }
            $cycle = $selfSlug !== '' ? self::cyclePath(self::graph($catalog, $selfSlug, $parent, $deps), $selfSlug) : null;
            if ($cycle) {
                $errors[] = __('Circular dependency: :path.', ['path' => implode(' → ', $cycle)]);
            }
            self::checkForward($selfTitle, $selfSlug, $deps, $parent, $catalog, $errors, $warnings);
            if (in_array($operation, ['install', 'update'], true)) {
                self::checkReverseVersion($selfTitle, $selfSlug, $version, $catalog, $errors);
            }
            self::checkReverseConflicts($selfTitle, $selfSlug, $version, $catalog, $errors);
            $errors = array_merge($errors, self::foreignManifestErrors($catalog, $selfSlug));
        }

        if ($operation === 'deactivate') {
            $errors = array_merge($errors, self::reversePresenceErrors($selfTitle, $selfSlug, $catalog, true));
        }
        if ($operation === 'delete') {
            $errors = array_merge($errors, self::reversePresenceErrors($selfTitle, $selfSlug, $catalog, false));
        }

        return [
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'rows' => self::rows($deps, $catalog),
        ];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return list<array<string, mixed>>
     */
    public static function installationSnapshot(array $manifest, ?array $catalog = null): array
    {
        $catalog = $catalog ?? self::installedCatalog();
        $read = self::readManifest($manifest);

        return self::rows($read['dependencies'], $catalog);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function installedCatalog(): array
    {
        $items = [];
        foreach (Module::all() as $module) {
            if (! is_object($module) || ! method_exists($module, 'getName') || ! method_exists($module, 'json')) {
                continue;
            }
            $json = $module->json()->getAttributes();
            $json = is_array($json) ? $json : [];
            $read = self::readManifest($json);
            $slug = trim((string) ($json['slug'] ?? ''));
            $items[] = [
                'name' => (string) $module->getName(),
                'slug' => $slug,
                'title' => self::titleFrom($json, (string) $module->getName()),
                'version' => trim((string) ($json['version'] ?? '')),
                'enabled' => method_exists($module, 'isEnabled') ? (bool) $module->isEnabled() : false,
                'parent' => self::parentOf($json),
                'dependencies' => $read['dependencies'],
                'declaration_errors' => $read['errors'],
            ];
        }

        return $items;
    }

    /**
     * Required dependencies for a live module card, with local install status.
     *
     * @param  list<array<string, mixed>>  $dependencies
     * @param  list<array<string, mixed>>  $catalog
     * @return list<array<string, mixed>>
     */
    public static function requiredListing(array $dependencies, array $catalog): array
    {
        $rows = [];
        foreach ($dependencies as $dep) {
            if (! is_array($dep)) {
                continue;
            }
            $type = trim((string) ($dep['type'] ?? ''));
            if ($type === '' && isset($dep['dependency_type'])) {
                $type = (string) (self::typeFromCode((string) $dep['dependency_type']) ?? '');
            }
            if ($type !== self::REQUIRED) {
                continue;
            }
            $slug = trim((string) ($dep['slug'] ?? ''));
            if ($slug === '' || ! self::isSlug($slug)) {
                continue;
            }
            $min = self::parseVersion($dep['minimum_version'] ?? null)['value'];
            $max = self::parseVersion($dep['maximum_version'] ?? null)['value'];
            $resolved = self::resolve($slug, $catalog);
            $module = is_array($resolved['module'] ?? null) ? $resolved['module'] : null;
            $have = trim((string) ($module['version'] ?? ''));
            $inRange = $module !== null && self::satisfies($have, $min, $max);
            if ($resolved['status'] !== 'found') {
                $status = $resolved['status'] === 'ambiguous' ? 'incompatible' : 'missing';
            } elseif (! $inRange) {
                $status = 'incompatible';
            } elseif (empty($module['enabled'])) {
                $status = 'disabled';
            } else {
                $status = 'active';
            }
            $title = trim((string) ($dep['title'] ?? ''));
            if ($title === '' && $module !== null) {
                $title = (string) $module['title'];
            }
            if ($title === '') {
                $title = $slug;
            }
            $rows[] = [
                'title' => $title,
                'slug' => $slug,
                'name' => (string) ($module['name'] ?? ''),
                'minimum_version' => $min,
                'maximum_version' => $max,
                'range' => self::rangeLabel($min, $max),
                'status' => $status,
                'status_label' => match ($status) {
                    'active' => __('Active'),
                    'disabled' => __('Disabled'),
                    'incompatible' => __('Incompatible'),
                    default => __('Missing'),
                },
                'installed_version' => $have,
            ];
        }

        return $rows;
    }

    /**
     * Installed-module relationship lines, keyed by nwidart module name.
     * Reads local module.json data only.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function installedSummaries(): array
    {
        $catalog = self::installedCatalog();
        $summaries = [];
        foreach ($catalog as $module) {
            $manifest = [
                'title' => $module['title'],
                'slug' => $module['slug'],
                'name' => $module['name'],
                'version' => $module['version'],
                'parent' => $module['parent'] !== '' ? $module['parent'] : null,
                'dependencies' => $module['dependencies'],
            ];
            $options = ['catalog' => $catalog];
            $activate = self::guard('activate', $manifest, $options);
            $deactivate = self::guard('deactivate', $manifest, $options);
            $delete = self::guard('delete', $manifest, $options);
            $requires = self::requiredListing($module['dependencies'], $catalog);
            $warnings = [];
            foreach ($requires as $row) {
                if ($row['status'] === 'missing') {
                    $warnings[] = __(':module is not installed.', ['module' => $row['title']]);
                } elseif ($row['status'] === 'disabled') {
                    $warnings[] = __(':module is disabled.', ['module' => $row['title']]);
                } elseif ($row['status'] === 'incompatible') {
                    $warnings[] = $row['installed_version'] !== ''
                        ? __(':module :version is outside the required range :range.', [
                            'module' => $row['title'],
                            'version' => $row['installed_version'],
                            'range' => $row['range'],
                        ])
                        : __(':module is incompatible with the required range :range.', [
                            'module' => $row['title'],
                            'range' => $row['range'],
                        ]);
                }
            }
            $requiredBy = [];
            $addons = [];
            foreach ($catalog as $other) {
                if ($other['name'] === $module['name']) {
                    continue;
                }
                if ($module['slug'] !== '' && $other['parent'] === $module['slug']) {
                    $addons[] = [
                        'title' => $other['title'],
                        'name' => $other['name'],
                    ];
                }
                foreach ($other['dependencies'] as $dep) {
                    if (($dep['type'] ?? '') === self::REQUIRED && $module['slug'] !== '' && ($dep['slug'] ?? '') === $module['slug']) {
                        $requiredBy[] = [
                            'title' => $other['title'],
                            'name' => $other['name'],
                        ];
                        break;
                    }
                }
            }
            $parent = null;
            if ($module['parent'] !== '') {
                $resolved = self::resolve($module['parent'], $catalog);
                $found = is_array($resolved['module'] ?? null) ? $resolved['module'] : null;
                $parent = [
                    'slug' => $module['parent'],
                    'title' => $found['title'] ?? $module['parent'],
                    'name' => $found['name'] ?? '',
                ];
            }
            $summaries[$module['name']] = [
                'requires' => $requires,
                'required_by' => $requiredBy,
                'parent' => $parent,
                'addons' => $addons,
                'warnings' => $warnings,
                'activate_blocked' => $activate['errors'] !== [],
                'deactivate_blocked' => $deactivate['errors'] !== [],
                'delete_blocked' => $delete['errors'] !== [],
            ];
        }

        return $summaries;
    }

    /**
     * @param  list<array<string, mixed>>  $catalog
     * @return array{status: string, module: ?array<string, mixed>}
     */
    public static function resolve(string $slug, array $catalog): array
    {
        $slug = trim($slug);
        if ($slug === '' || ! self::isSlug($slug)) {
            return ['status' => 'invalid', 'module' => null];
        }
        $matches = [];
        foreach ($catalog as $module) {
            if (($module['slug'] ?? '') === $slug) {
                $matches[] = $module;
            }
        }
        if (count($matches) === 0) {
            return ['status' => 'missing', 'module' => null];
        }
        if (count($matches) > 1) {
            return ['status' => 'ambiguous', 'module' => null];
        }

        return ['status' => 'found', 'module' => $matches[0]];
    }

    public static function satisfies(?string $version, ?string $min, ?string $max): bool
    {
        if ($min === null && $max === null) {
            return true;
        }
        $version = trim((string) $version);
        if ($version === '') {
            return false;
        }
        if ($min !== null && version_compare($version, $min, '<')) {
            return false;
        }
        if ($max !== null && version_compare($version, $max, '>')) {
            return false;
        }

        return true;
    }

    public static function conflicts(?string $version, ?string $min, ?string $max): bool
    {
        if ($min === null && $max === null) {
            return true;
        }
        $version = trim((string) $version);
        if ($version === '') {
            return true;
        }
        if ($min !== null && version_compare($version, $min, '<')) {
            return false;
        }
        if ($max !== null && version_compare($version, $max, '>')) {
            return false;
        }

        return true;
    }

    public static function rangeLabel(?string $min, ?string $max): string
    {
        if ($min !== null && $max !== null && $min === $max) {
            return __('exactly :version', ['version' => $min]);
        }
        if ($min !== null && $max !== null) {
            return $min.' – '.$max;
        }
        if ($min !== null) {
            return $min.'+';
        }
        if ($max !== null) {
            return '≤ '.$max;
        }

        return __('any version');
    }

    /**
     * @param  mixed  $list
     * @return array{dependencies: list<array<string, mixed>>, errors: list<string>}
     */
    private static function parseDependencyList(mixed $list, string $selfSlug, string $selfTitle): array
    {
        if (! is_array($list) || ! array_is_list($list)) {
            return [
                'dependencies' => [],
                'errors' => [__('The dependencies value must be a list of dependency objects.')],
            ];
        }

        $dependencies = [];
        $errors = [];
        $seen = [];
        foreach ($list as $item) {
            if (! is_array($item)) {
                $errors[] = __('A dependency declaration is malformed and was not ignored.');
                continue;
            }
            $slug = trim((string) ($item['slug'] ?? ''));
            $type = trim((string) ($item['type'] ?? ''));
            if ($type === '' && isset($item['dependency_type'])) {
                $type = (string) (self::typeFromCode((string) $item['dependency_type']) ?? '');
            }
            $title = trim((string) ($item['title'] ?? '')) ?: $slug;
            if ($slug === '' || ! self::isSlug($slug)) {
                $errors[] = __('A dependency has an empty or invalid marketplace slug.');
                continue;
            }
            if (! in_array($type, self::types(), true)) {
                $errors[] = __('Dependency :slug has an invalid type.', ['slug' => $slug]);
                continue;
            }
            $min = self::parseVersion($item['minimum_version'] ?? null);
            $max = self::parseVersion($item['maximum_version'] ?? null);
            if ($min['error'] || $max['error']) {
                $errors[] = __('Dependency :slug has an invalid version bound. :detail', [
                    'slug' => $slug,
                    'detail' => $min['error'] ?: $max['error'],
                ]);
                continue;
            }
            if ($min['value'] !== null && $max['value'] !== null && version_compare($min['value'], $max['value'], '>')) {
                $errors[] = __('Dependency :slug has a minimum version :min above its maximum version :max.', [
                    'slug' => $slug,
                    'min' => $min['value'],
                    'max' => $max['value'],
                ]);
                continue;
            }
            if ($selfSlug !== '' && $slug === $selfSlug) {
                $errors[] = __(':title (:slug) cannot depend on itself.', [
                    'title' => $selfTitle !== '' ? $selfTitle : $selfSlug,
                    'slug' => $selfSlug,
                ]);
                continue;
            }
            if (isset($seen[$slug])) {
                $errors[] = __('Dependency :slug is declared more than once (:first and :second).', [
                    'slug' => $slug,
                    'first' => $seen[$slug],
                    'second' => $type,
                ]);
                continue;
            }
            $seen[$slug] = $type;
            $dependencies[] = [
                'slug' => $slug,
                'type' => $type,
                'minimum_version' => $min['value'],
                'maximum_version' => $max['value'],
                'title' => $title,
            ];
        }

        return ['dependencies' => $dependencies, 'errors' => $errors];
    }

    /**
     * @return array{dependencies: list<array<string, mixed>>, errors: list<string>}
     */
    private static function parseLegacyRequires(mixed $requires, string $selfSlug, string $selfTitle): array
    {
        if (! is_array($requires)) {
            return [
                'dependencies' => [],
                'errors' => [__('The legacy requires value is malformed and was not ignored.')],
            ];
        }
        if ($requires === []) {
            return ['dependencies' => [], 'errors' => []];
        }

        $items = [];
        $errors = [];
        if (array_is_list($requires)) {
            foreach ($requires as $value) {
                if (! is_string($value)) {
                    $errors[] = __('A legacy requires entry is malformed and was not ignored.');
                    continue;
                }
                $items[] = [
                    'slug' => trim($value),
                    'type' => self::REQUIRED,
                    'minimum_version' => null,
                    'maximum_version' => null,
                ];
            }
        } else {
            foreach ($requires as $slug => $constraint) {
                if (! is_string($slug) || ! is_scalar($constraint)) {
                    $errors[] = __('A legacy requires entry is malformed and was not ignored.');
                    continue;
                }
                $bounds = self::parseLegacyConstraint((string) $constraint);
                if ($bounds['error'] !== null) {
                    $errors[] = __('Legacy required dependency :slug has an invalid constraint ":constraint".', [
                        'slug' => trim($slug),
                        'constraint' => (string) $constraint,
                    ]);
                    continue;
                }
                $items[] = [
                    'slug' => trim($slug),
                    'type' => self::REQUIRED,
                    'minimum_version' => $bounds['min'],
                    'maximum_version' => $bounds['max'],
                ];
            }
        }

        $parsed = self::parseDependencyList($items, $selfSlug, $selfTitle);

        return [
            'dependencies' => $parsed['dependencies'],
            'errors' => array_values(array_unique(array_merge($errors, $parsed['errors']))),
        ];
    }

    /**
     * @return array{min: ?string, max: ?string, error: ?string}
     */
    private static function parseLegacyConstraint(string $constraint): array
    {
        $constraint = trim($constraint);
        if ($constraint === '' || $constraint === '*' || strcasecmp($constraint, 'any') === 0) {
            return ['min' => null, 'max' => null, 'error' => null];
        }
        if (str_contains($constraint, '..')) {
            [$min, $max] = array_pad(explode('..', $constraint, 2), 2, '');
            $min = trim($min);
            $max = trim($max);

            return self::legacyBounds($min === '' ? null : $min, $max === '' ? null : $max);
        }
        if (preg_match('/^>=\s*(\S+)(?:\s+<=\s*(\S+))?$/', $constraint, $match)) {
            return self::legacyBounds($match[1], $match[2] ?? null);
        }
        if (preg_match('/^<=\s*(\S+)$/', $constraint, $match)) {
            return self::legacyBounds(null, $match[1]);
        }
        if (self::isVersion($constraint)) {
            return ['min' => $constraint, 'max' => null, 'error' => null];
        }

        return ['min' => null, 'max' => null, 'error' => 'invalid'];
    }

    /**
     * @return array{min: ?string, max: ?string, error: ?string}
     */
    private static function legacyBounds(?string $min, ?string $max): array
    {
        if ($min !== null && ! self::isVersion($min)) {
            return ['min' => null, 'max' => null, 'error' => 'invalid'];
        }
        if ($max !== null && ! self::isVersion($max)) {
            return ['min' => null, 'max' => null, 'error' => 'invalid'];
        }
        if ($min !== null && $max !== null && version_compare($min, $max, '>')) {
            return ['min' => null, 'max' => null, 'error' => 'invalid'];
        }

        return ['min' => $min, 'max' => $max, 'error' => null];
    }

    /**
     * @param  list<array<string, mixed>>  $base
     * @param  list<array<string, mixed>>  $extra
     * @param  list<string>  $errors
     * @return list<array<string, mixed>>
     */
    private static function mergeLists(array $base, array $extra, array &$errors): array
    {
        $bySlug = [];
        foreach ([$base, $extra] as $source) {
            foreach ($source as $dep) {
                $slug = $dep['slug'];
                if (! isset($bySlug[$slug])) {
                    $bySlug[$slug] = $dep;
                    continue;
                }
                $current = $bySlug[$slug];
                $left = $current['type'];
                $right = $dep['type'];
                if ($left === $right) {
                    $merged = $left === self::CONFLICT
                        ? self::widenConflict($current, $dep)
                        : self::narrowRequired($current, $dep);
                    if ($merged['error'] !== null) {
                        $errors[] = $merged['error'];
                        continue;
                    }
                    $bySlug[$slug] = $merged['dependency'];
                    continue;
                }
                if (
                    ($left === self::REQUIRED && $right === self::OPTIONAL)
                    || ($left === self::OPTIONAL && $right === self::REQUIRED)
                ) {
                    $required = $left === self::REQUIRED ? $current : $dep;
                    $bySlug[$slug] = $required;
                    continue;
                }
                if (
                    ($left === self::CONFLICT && $right === self::OPTIONAL)
                    || ($left === self::OPTIONAL && $right === self::CONFLICT)
                ) {
                    $bySlug[$slug] = $left === self::CONFLICT ? $current : $dep;
                    continue;
                }
                $errors[] = __('Dependency :slug is required in one source and a conflict in the other. The operation is blocked so neither rule is dropped.', [
                    'slug' => $slug,
                ]);
            }
        }

        return array_values($bySlug);
    }

    /**
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     * @return array{dependency: array<string, mixed>, error: ?string}
     */
    private static function narrowRequired(array $left, array $right): array
    {
        $min = self::higher($left['minimum_version'], $right['minimum_version']);
        $max = self::lower($left['maximum_version'], $right['maximum_version']);
        if ($min !== null && $max !== null && version_compare($min, $max, '>')) {
            return [
                'dependency' => $left,
                'error' => __('Required dependency :slug has no overlapping version range (:left and :right).', [
                    'slug' => $left['slug'],
                    'left' => self::rangeLabel($left['minimum_version'], $left['maximum_version']),
                    'right' => self::rangeLabel($right['minimum_version'], $right['maximum_version']),
                ]),
            ];
        }
        $left['minimum_version'] = $min;
        $left['maximum_version'] = $max;
        $left['title'] = $left['title'] !== $left['slug'] ? $left['title'] : $right['title'];

        return ['dependency' => $left, 'error' => null];
    }

    /**
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     * @return array{dependency: array<string, mixed>, error: ?string}
     */
    private static function widenConflict(array $left, array $right): array
    {
        if (self::containsRange($left, $right)) {
            return ['dependency' => $left, 'error' => null];
        }
        if (self::containsRange($right, $left)) {
            $right['title'] = $left['title'] !== $left['slug'] ? $left['title'] : $right['title'];

            return ['dependency' => $right, 'error' => null];
        }
        if (! self::rangesOverlap($left, $right)) {
            return [
                'dependency' => $left,
                'error' => __('Conflict :slug is declared with separate version ranges (:left and :right). Neither range was discarded.', [
                    'slug' => $left['slug'],
                    'left' => self::rangeLabel($left['minimum_version'], $left['maximum_version']),
                    'right' => self::rangeLabel($right['minimum_version'], $right['maximum_version']),
                ]),
            ];
        }
        $left['minimum_version'] = self::lower($left['minimum_version'], $right['minimum_version']);
        $left['maximum_version'] = self::higher($left['maximum_version'], $right['maximum_version']);

        return ['dependency' => $left, 'error' => null];
    }

    /**
     * @param  array<string, mixed>  $outer
     * @param  array<string, mixed>  $inner
     */
    private static function containsRange(array $outer, array $inner): bool
    {
        $outerMin = $outer['minimum_version'];
        $outerMax = $outer['maximum_version'];
        $innerMin = $inner['minimum_version'];
        $innerMax = $inner['maximum_version'];
        $minOk = $outerMin === null || ($innerMin !== null && version_compare($outerMin, $innerMin, '<='));
        $maxOk = $outerMax === null || ($innerMax !== null && version_compare($outerMax, $innerMax, '>='));

        return $minOk && $maxOk;
    }

    /**
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     */
    private static function rangesOverlap(array $left, array $right): bool
    {
        $leftMax = $left['maximum_version'];
        $rightMin = $right['minimum_version'];
        $rightMax = $right['maximum_version'];
        $leftMin = $left['minimum_version'];
        if ($leftMax !== null && $rightMin !== null && version_compare($leftMax, $rightMin, '<')) {
            return false;
        }
        if ($rightMax !== null && $leftMin !== null && version_compare($rightMax, $leftMin, '<')) {
            return false;
        }

        return true;
    }

    private static function higher(?string $left, ?string $right): ?string
    {
        if ($left === null) {
            return $right;
        }
        if ($right === null) {
            return $left;
        }

        return version_compare($left, $right, '>=') ? $left : $right;
    }

    private static function lower(?string $left, ?string $right): ?string
    {
        if ($left === null) {
            return $right;
        }
        if ($right === null) {
            return $left;
        }

        return version_compare($left, $right, '<=') ? $left : $right;
    }

    /**
     * @param  list<array<string, mixed>>  $catalog
     * @param  list<array<string, mixed>>  $deps
     * @return array<string, list<string>>
     */
    private static function graph(array $catalog, string $selfSlug, string $parent, array $deps): array
    {
        $graph = [];
        foreach ($catalog as $module) {
            $slug = trim((string) ($module['slug'] ?? ''));
            if ($slug === '' || $slug === $selfSlug) {
                continue;
            }
            $graph[$slug] = self::mandatoryTargets((string) ($module['parent'] ?? ''), (array) ($module['dependencies'] ?? []), $slug);
        }
        if ($selfSlug !== '') {
            $graph[$selfSlug] = self::mandatoryTargets($parent, $deps, $selfSlug);
        }

        return $graph;
    }

    /**
     * @param  list<array<string, mixed>>  $deps
     * @return list<string>
     */
    private static function mandatoryTargets(string $parent, array $deps, string $selfSlug): array
    {
        $targets = [];
        $parent = trim($parent);
        if ($parent !== '' && $parent !== $selfSlug) {
            $targets[] = $parent;
        }
        foreach ($deps as $dep) {
            if (($dep['type'] ?? '') !== self::REQUIRED) {
                continue;
            }
            $slug = trim((string) ($dep['slug'] ?? ''));
            if ($slug !== '' && $slug !== $selfSlug) {
                $targets[] = $slug;
            }
        }

        return array_values(array_unique($targets));
    }

    /**
     * @param  list<array<string, mixed>>  $deps
     * @param  list<array<string, mixed>>  $catalog
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    private static function checkForward(string $selfTitle, string $selfSlug, array $deps, string $parent, array $catalog, array &$errors, array &$warnings): void
    {
        $seen = [];
        if ($selfSlug !== '') {
            $seen[$selfSlug] = true;
        }
        foreach ($deps as $dep) {
            self::checkOne($selfTitle, $dep, $catalog, $errors, $warnings, $seen);
        }
        if ($parent !== '') {
            self::checkParent($selfTitle, $parent, $catalog, $errors);
        }
    }

    /**
     * @param  array<string, mixed>  $dep
     * @param  list<array<string, mixed>>  $catalog
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     * @param  array<string, bool>  $seen
     */
    private static function checkOne(string $selfTitle, array $dep, array $catalog, array &$errors, array &$warnings, array &$seen): void
    {
        $slug = $dep['slug'];
        $resolved = self::resolve($slug, $catalog);
        $label = $dep['title'] !== '' ? $dep['title'] : $slug;
        $range = self::rangeLabel($dep['minimum_version'], $dep['maximum_version']);
        $type = $dep['type'];

        if ($type === self::OPTIONAL) {
            if ($resolved['status'] === 'missing') {
                $warnings[] = __(':module optionally works with :name (:slug), which is not installed. This does not block the operation.', [
                    'module' => $selfTitle,
                    'name' => $label,
                    'slug' => $slug,
                ]);
            } elseif ($resolved['status'] === 'ambiguous') {
                $warnings[] = __(':module optionally references :slug, which matches more than one installed module.', [
                    'module' => $selfTitle,
                    'slug' => $slug,
                ]);
            } elseif ($resolved['status'] === 'found') {
                $module = $resolved['module'];
                $status = ! empty($module['enabled']) ? __('active') : __('disabled');
                $have = trim((string) ($module['version'] ?? ''));
                if (empty($module['enabled']) || ! self::satisfies($have, $dep['minimum_version'], $dep['maximum_version'])) {
                    $warnings[] = __(':module optionally expects :name (:slug) :range. Installed version is :version (:status). This does not block the operation.', [
                        'module' => $selfTitle,
                        'name' => $label,
                        'slug' => $slug,
                        'range' => $range,
                        'version' => $have !== '' ? $have : __('unknown'),
                        'status' => $status,
                    ]);
                }
            }

            return;
        }

        if ($type === self::CONFLICT) {
            if ($resolved['status'] === 'ambiguous') {
                $errors[] = __(':module conflicts with :slug, but that slug matches more than one installed module.', [
                    'module' => $selfTitle,
                    'slug' => $slug,
                ]);

                return;
            }
            if ($resolved['status'] !== 'found') {
                return;
            }
            $module = $resolved['module'];
            $have = trim((string) ($module['version'] ?? ''));
            if (self::conflicts($have, $dep['minimum_version'], $dep['maximum_version'])) {
                $errors[] = __(':module conflicts with :name (:slug) :range. Installed version is :version (:status). Disabled modules still count as conflicts.', [
                    'module' => $selfTitle,
                    'name' => $module['title'] ?? $label,
                    'slug' => $slug,
                    'range' => $range,
                    'version' => $have !== '' ? $have : __('unknown'),
                    'status' => ! empty($module['enabled']) ? __('active') : __('disabled'),
                ]);
            }

            return;
        }

        if ($resolved['status'] === 'ambiguous') {
            $errors[] = __('Required module :name (:slug) matches more than one installed module.', [
                'name' => $label,
                'slug' => $slug,
            ]);

            return;
        }
        if ($resolved['status'] !== 'found') {
            $errors[] = __(':module requires :name (:slug) :range, and it is not installed.', [
                'module' => $selfTitle,
                'name' => $label,
                'slug' => $slug,
                'range' => $range,
            ]);

            return;
        }

        $module = $resolved['module'];
        $have = trim((string) ($module['version'] ?? ''));
        $status = ! empty($module['enabled']) ? __('active') : __('disabled');
        if (empty($module['enabled'])) {
            $errors[] = __(':module requires :name (:slug) :range. Installed version is :version and it is disabled.', [
                'module' => $selfTitle,
                'name' => $module['title'] ?? $label,
                'slug' => $slug,
                'range' => $range,
                'version' => $have !== '' ? $have : __('unknown'),
            ]);

            return;
        }
        if (! self::satisfies($have, $dep['minimum_version'], $dep['maximum_version'])) {
            $errors[] = __(':module requires :name (:slug) :range. Installed version is :version (:status).', [
                'module' => $selfTitle,
                'name' => $module['title'] ?? $label,
                'slug' => $slug,
                'range' => $range,
                'version' => $have !== '' ? $have : __('unknown'),
                'status' => $status,
            ]);

            return;
        }

        if (isset($seen[$slug])) {
            return;
        }
        $seen[$slug] = true;
        foreach ((array) ($module['dependencies'] ?? []) as $next) {
            if (($next['type'] ?? '') !== self::REQUIRED) {
                continue;
            }
            self::checkOne($selfTitle, $next, $catalog, $errors, $warnings, $seen);
        }
        $nextParent = trim((string) ($module['parent'] ?? ''));
        if ($nextParent !== '') {
            self::checkParent($selfTitle, $nextParent, $catalog, $errors);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $catalog
     * @param  list<string>  $errors
     */
    private static function checkParent(string $selfTitle, string $parentSlug, array $catalog, array &$errors): void
    {
        $resolved = self::resolve($parentSlug, $catalog);
        if ($resolved['status'] === 'ambiguous') {
            $errors[] = __('Parent :slug matches more than one installed module, so :module cannot continue.', [
                'slug' => $parentSlug,
                'module' => $selfTitle,
            ]);

            return;
        }
        if ($resolved['status'] !== 'found') {
            $errors[] = __('Parent :slug must be installed and active before :module can be installed or activated.', [
                'slug' => $parentSlug,
                'module' => $selfTitle,
            ]);

            return;
        }
        $module = $resolved['module'];
        if (empty($module['enabled'])) {
            $errors[] = __('Parent :name (:slug) is installed (:version) but disabled. Activate it before continuing with :module.', [
                'name' => $module['title'] ?? $parentSlug,
                'slug' => $parentSlug,
                'version' => trim((string) ($module['version'] ?? '')) ?: __('unknown'),
                'module' => $selfTitle,
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $catalog
     * @param  list<string>  $errors
     */
    private static function checkReverseVersion(string $selfTitle, string $selfSlug, string $version, array $catalog, array &$errors): void
    {
        if ($selfSlug === '') {
            return;
        }
        foreach ($catalog as $other) {
            if (($other['slug'] ?? '') === $selfSlug) {
                continue;
            }
            foreach ((array) ($other['dependencies'] ?? []) as $dep) {
                if (($dep['type'] ?? '') !== self::REQUIRED || ($dep['slug'] ?? '') !== $selfSlug) {
                    continue;
                }
                if (self::satisfies($version, $dep['minimum_version'], $dep['maximum_version'])) {
                    continue;
                }
                $errors[] = __('Updating :module (:slug) to :version is blocked because :dependent (:dependent_slug) requires :range. That module is :status.', [
                    'module' => $selfTitle,
                    'slug' => $selfSlug,
                    'version' => $version !== '' ? $version : __('an unknown version'),
                    'dependent' => $other['title'] ?? $other['slug'],
                    'dependent_slug' => $other['slug'],
                    'range' => self::rangeLabel($dep['minimum_version'], $dep['maximum_version']),
                    'status' => ! empty($other['enabled']) ? __('active') : __('disabled'),
                ]);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $catalog
     * @param  list<string>  $errors
     */
    private static function checkReverseConflicts(string $selfTitle, string $selfSlug, string $version, array $catalog, array &$errors): void
    {
        if ($selfSlug === '') {
            return;
        }
        foreach ($catalog as $other) {
            if (($other['slug'] ?? '') === $selfSlug) {
                continue;
            }
            foreach ((array) ($other['dependencies'] ?? []) as $dep) {
                if (($dep['type'] ?? '') !== self::CONFLICT || ($dep['slug'] ?? '') !== $selfSlug) {
                    continue;
                }
                if (! self::conflicts($version, $dep['minimum_version'], $dep['maximum_version'])) {
                    continue;
                }
                $errors[] = __('Installed module :dependent (:dependent_slug, :status) conflicts with :module (:slug) :range. Proposed version is :version.', [
                    'dependent' => $other['title'] ?? $other['slug'],
                    'dependent_slug' => $other['slug'],
                    'status' => ! empty($other['enabled']) ? __('active') : __('disabled'),
                    'module' => $selfTitle,
                    'slug' => $selfSlug,
                    'range' => self::rangeLabel($dep['minimum_version'], $dep['maximum_version']),
                    'version' => $version !== '' ? $version : __('unknown'),
                ]);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $catalog
     * @return list<string>
     */
    private static function reversePresenceErrors(string $selfTitle, string $selfSlug, array $catalog, bool $activeOnly): array
    {
        if ($selfSlug === '') {
            return [];
        }
        $errors = self::foreignManifestErrors($catalog, $selfSlug, $activeOnly);
        foreach ($catalog as $start) {
            $slug = trim((string) ($start['slug'] ?? ''));
            if ($slug === '' || $slug === $selfSlug) {
                continue;
            }
            if ($activeOnly && empty($start['enabled'])) {
                continue;
            }
            $path = self::pathTo($start, $selfSlug, $catalog);
            if ($path === null) {
                continue;
            }
            $directParent = trim((string) ($start['parent'] ?? '')) === $selfSlug;
            $directRequired = false;
            $requiredRange = __('any version');
            foreach ((array) ($start['dependencies'] ?? []) as $dep) {
                if (($dep['type'] ?? '') === self::REQUIRED && ($dep['slug'] ?? '') === $selfSlug) {
                    $directRequired = true;
                    $requiredRange = self::rangeLabel($dep['minimum_version'] ?? null, $dep['maximum_version'] ?? null);
                }
            }
            $status = ! empty($start['enabled']) ? __('active') : __('disabled');
            if (count($path) === 2 && $directParent && ! $directRequired) {
                $reason = __('as its parent');
            } elseif (count($path) === 2 && $directRequired && ! $directParent) {
                $reason = __('as a required dependency (:range)', ['range' => $requiredRange]);
            } elseif (count($path) === 2) {
                $reason = __('as its parent and as a required dependency (:range)', ['range' => $requiredRange]);
            } else {
                $reason = __('through :via', ['via' => implode(' → ', array_slice($path, 1, -1))]);
            }
            $errors[] = $activeOnly
                ? __(':module (:slug) cannot be deactivated because :dependent (:dependent_slug) is active and depends on it :reason.', [
                    'module' => $selfTitle,
                    'slug' => $selfSlug,
                    'dependent' => $start['title'] ?? $slug,
                    'dependent_slug' => $slug,
                    'reason' => $reason,
                ])
                : __(':module (:slug) cannot be deleted because installed module :dependent (:dependent_slug, :status) depends on it :reason.', [
                    'module' => $selfTitle,
                    'slug' => $selfSlug,
                    'dependent' => $start['title'] ?? $slug,
                    'dependent_slug' => $slug,
                    'status' => $status,
                    'reason' => $reason,
                ]);
        }

        return $errors;
    }

    /**
     * @param  array<string, mixed>  $start
     * @param  list<array<string, mixed>>  $catalog
     * @return list<string>|null
     */
    private static function pathTo(array $start, string $target, array $catalog): ?array
    {
        $bySlug = [];
        foreach ($catalog as $module) {
            $slug = trim((string) ($module['slug'] ?? ''));
            if ($slug !== '') {
                $bySlug[$slug][] = $module;
            }
        }
        $queue = [[$start, [$start['title'] ?? $start['slug']]]];
        $seen = [trim((string) $start['slug']) => true];
        while ($queue) {
            [$node, $titles] = array_shift($queue);
            foreach (self::mandatoryTargets((string) ($node['parent'] ?? ''), (array) ($node['dependencies'] ?? []), (string) ($node['slug'] ?? '')) as $next) {
                if ($next === $target) {
                    return array_merge($titles, [$target]);
                }
                if (isset($seen[$next]) || ! isset($bySlug[$next]) || count($bySlug[$next]) !== 1) {
                    continue;
                }
                $seen[$next] = true;
                $queue[] = [$bySlug[$next][0], array_merge($titles, [$bySlug[$next][0]['title'] ?? $next])];
            }
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $catalog
     * @return list<string>
     */
    private static function foreignManifestErrors(array $catalog, string $selfSlug, ?bool $activeOnly = null): array
    {
        $errors = [];
        foreach ($catalog as $module) {
            if (($module['slug'] ?? '') === $selfSlug || empty($module['declaration_errors'])) {
                continue;
            }
            if ($activeOnly === true && empty($module['enabled'])) {
                continue;
            }
            $errors[] = __('Installed module :title (:slug) has an invalid dependency declaration: :reason', [
                'title' => $module['title'] ?? $module['slug'],
                'slug' => $module['slug'] !== '' ? $module['slug'] : __('no slug'),
                'reason' => $module['declaration_errors'][0],
            ]);
        }

        return $errors;
    }

    /**
     * @param  list<array<string, mixed>>  $deps
     * @param  list<array<string, mixed>>  $catalog
     * @return list<array<string, mixed>>
     */
    private static function rows(array $deps, array $catalog): array
    {
        $rows = [];
        foreach ($deps as $dep) {
            $resolved = self::resolve($dep['slug'], $catalog);
            $module = is_array($resolved['module'] ?? null) ? $resolved['module'] : [];
            $have = trim((string) ($module['version'] ?? ''));
            $active = $resolved['status'] === 'found' && ! empty($module['enabled']);
            $inRange = self::satisfies($have, $dep['minimum_version'], $dep['maximum_version']);
            $conflictHit = $resolved['status'] === 'found'
                && self::conflicts($have, $dep['minimum_version'], $dep['maximum_version']);
            $ok = match ($dep['type']) {
                self::OPTIONAL => true,
                self::CONFLICT => ! $conflictHit && $resolved['status'] !== 'ambiguous',
                default => $resolved['status'] === 'found' && $active && $inRange,
            };
            $rows[] = [
                'name' => $dep['title'] ?: $dep['slug'],
                'slug' => $dep['slug'],
                'type' => $dep['type'],
                'need' => self::rangeLabel($dep['minimum_version'], $dep['maximum_version']),
                'installed' => $resolved['status'] === 'found',
                'installed_version' => $have,
                'status' => $resolved['status'] === 'found'
                    ? (! empty($module['enabled']) ? 'active' : 'disabled')
                    : $resolved['status'],
                'ok' => $ok,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private static function parentOf(array $manifest): string
    {
        if (! array_key_exists('parent', $manifest) || $manifest['parent'] === null) {
            return '';
        }

        return trim((string) $manifest['parent']);
    }

    /**
     * @param  array<string, mixed>  $manifest
     */
    private static function titleFrom(array $manifest, string $fallback): string
    {
        $title = trim((string) ($manifest['title'] ?? ''));
        if ($title !== '') {
            return $title;
        }
        $name = trim((string) ($manifest['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }

        return $fallback !== '' ? $fallback : __('Module');
    }
}
