<?php

namespace App\Support;

/**
 * Installed-module classification.
 * Core, add-on (has a parent) and standalone module are separate from product type and from required dependencies.
 */
class ModuleKind
{
    public const CORE = 'core';

    public const ADDON = 'addon';

    public const MODULE = 'module';

    public const PARENT = 'parent';

    /**
     * @param  object  $module  Nwidart module
     * @param  list<string>  $protectedNames
     */
    public static function kind(object $module, array $protectedNames = []): string
    {
        $name = method_exists($module, 'getName') ? (string) $module->getName() : '';
        if ($name !== '' && in_array($name, $protectedNames, true)) {
            return self::CORE;
        }

        $parent = trim((string) (method_exists($module, 'get') ? $module->get('parent') : ''));
        if ($parent !== '') {
            return self::ADDON;
        }

        return self::MODULE;
    }

    public static function label(string $kind): string
    {
        return match ($kind) {
            self::CORE => __('Core'),
            self::ADDON => __('Add-on'),
            self::PARENT => __('Parent'),
            default => __('Module'),
        };
    }

    /**
     * @param  iterable<int, object>  $modules
     */
    public static function isParent(object $module, iterable $modules): bool
    {
        $name = method_exists($module, 'getName') ? trim((string) $module->getName()) : '';
        $slug = method_exists($module, 'get') ? trim((string) $module->get('slug')) : '';
        if ($slug === '') {
            return false;
        }

        foreach ($modules as $other) {
            if (! is_object($other) || ! method_exists($other, 'get')) {
                continue;
            }
            if (method_exists($other, 'getName') && $name !== '' && $other->getName() === $name) {
                continue;
            }
            $parent = trim((string) $other->get('parent'));
            if ($parent !== '' && $parent === $slug) {
                return true;
            }
        }

        return false;
    }

    public static function iconUrl(object $module): string
    {
        if (! method_exists($module, 'get')) {
            return '';
        }
        foreach (['icon', 'logo'] as $key) {
            $candidate = trim((string) $module->get($key));
            if (self::isIconUrl($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    public static function isIconUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '') {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return true;
        }

        return (bool) (filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url));
    }
}
