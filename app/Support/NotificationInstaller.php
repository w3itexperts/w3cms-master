<?php

namespace App\Support;

use App\Models\Notification;
use App\Models\NotificationConfig;
use App\Models\NotificationTemplate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Nwidart\Modules\Facades\Module;

/**
 * Reads the notification files of Core and of every module, and adds or removes
 * their rows in notification_config / notification_templates / notifications.
 *
 * A module brings two files:
 *   Modules/<Name>/notifications.php                              placeholders (read when sending)
 *   Modules/<Name>/Database/Seeders/notification_events.php       events + templates (read on install/update/uninstall)
 *
 * Core's own files are app/Support/notification_placeholders.php and
 * database/seeders/notification_events.php. See docs/claude/notifications.md.
 */
class NotificationInstaller
{
	public const CORE = 'Core';

	private const OWNERS_CACHE_KEY = 'notifications.owners';

	private static ?array $owners = null;

	private static ?array $definitions = null;

	/**
	 * Insert the events of Core (default) or of one module.
	 * An event code that already exists is skipped, so edited templates are kept.
	 *
	 * @return int number of events added
	 */
	public static function addEvents(string $source = self::CORE): int
	{
		self::flush();

		$file   = self::eventsFile($source);
		$events = $file['events'];
		if (!$events) {
			return 0;
		}

		$added = DB::transaction(function () use ($events, $file, $source) {
			$existing = NotificationConfig::whereIn('code', array_keys($events))->pluck('id', 'code')
				->mapWithKeys(fn ($id, $code) => [strtoupper($code) => $id]);
			$added = 0;

			foreach ($events as $code => $event) {
				if ($existing->has(strtoupper($code))) {
					continue;
				}

				$config = new NotificationConfig();
				$config->title              = $event['title'];
				$config->code               = $code;
				$config->table_model        = $event['model'];
				$config->notification_types = $event['types'] ?? '1,2';
				$config->placeholders       = $event['placeholders'] ?? self::describe($event['model'], $source);
				$config->status             = $event['status'] ?? 1;
				$config->save();

				foreach ($event['templates'] ?? [] as $type => $template) {
					$row = new NotificationTemplate();
					$row->notification_config_id = $config->id;
					$row->notification_type_id   = $type;
					$row->subject                = $template['subject'] ?? '';
					$row->slug                   = Str::limit(Str::slug($code.' '.($template['subject'] ?? '')), 250, '');
					$row->content                = $template['content'] ?? '';
					$row->save();
				}
				$added++;
			}

			self::applyFixes($file['fixes'], $existing);

			return $added;
		});

		self::flush();

		return $added;
	}

	/**
	 * Correct known mistakes in rows installed by an older version:
	 * 'fixes' => ['CODE' => ['wrong text' => 'right text']]. Nothing else in the row changes.
	 */
	private static function applyFixes(array $fixes, $existing): void
	{
		foreach ($fixes as $code => $replace) {
			$id = $existing->get(strtoupper($code));
			if (!$id) {
				continue;
			}
			$config = NotificationConfig::find($id);
			$config->placeholders = strtr((string) $config->placeholders, $replace);
			$config->save();

			foreach (NotificationTemplate::where('notification_config_id', $id)->get() as $template) {
				$template->subject = strtr((string) $template->subject, $replace);
				$template->content = strtr((string) $template->content, $replace);
				$template->save();
			}
		}
	}

	/**
	 * Event codes that only this module declares. Read them BEFORE the module folder is
	 * deleted, then pass them to deleteEvents().
	 */
	public static function codes(string $module): array
	{
		return array_values(array_map(
			fn ($owner) => $owner['code'],
			array_filter(self::owners(), fn ($owner) => $owner['source'] === $module)
		));
	}

	/**
	 * Delete events, their templates and their notification history.
	 *
	 * @return int number of events deleted
	 */
	public static function deleteEvents(array $codes): int
	{
		self::flush();
		if (!$codes) {
			return 0;
		}

		return DB::transaction(function () use ($codes) {
			$ids = NotificationConfig::whereIn('code', $codes)->pluck('id');

			Notification::whereIn('notification_config_id', $ids)->delete();
			NotificationTemplate::whereIn('notification_config_id', $ids)->delete();

			return NotificationConfig::whereIn('id', $ids)->delete();
		});
	}

	/**
	 * Which file declares an event: ['LEAD-ANL' => ['code', 'source', 'private']].
	 * Cached; the key contains the file times, so an edited file is picked up by itself.
	 */
	public static function owners(): array
	{
		if (self::$owners !== null) {
			return self::$owners;
		}

		$paths = [];
		foreach (self::sources() as $source => $base) {
			$path = self::eventsPath($source, $base);
			if (is_file($path)) {
				$paths[$source] = $path;
			}
		}
		$signature = md5(json_encode(array_map(fn ($path) => $path.filemtime($path), $paths)));

		$cached = Cache::get(self::OWNERS_CACHE_KEY);
		if (is_array($cached) && ($cached['signature'] ?? '') === $signature) {
			return self::$owners = $cached['owners'];
		}

		$owners = [];
		foreach (array_keys($paths) as $source) {
			foreach (self::eventsFile($source)['events'] as $code => $event) {
				// The first file wins (Core first), so a module can never take over a Core event.
				$owners[strtoupper($code)] ??= [
					'code'    => $code,
					'source'  => $source,
					'private' => !empty($event['private']),
				];
			}
		}
		Cache::forever(self::OWNERS_CACHE_KEY, ['signature' => $signature, 'owners' => $owners]);

		return self::$owners = $owners;
	}

	/**
	 * Owner of one event code; events created by hand in the admin belong to Core.
	 */
	public static function owner(string $code): array
	{
		return self::owners()[strtoupper($code)] ?? ['code' => $code, 'source' => self::CORE, 'private' => false];
	}

	/**
	 * Codes of private events (OTP): never stored, never listed, cannot be switched off.
	 */
	public static function privateCodes(): array
	{
		return array_column(array_filter(self::owners(), fn ($owner) => $owner['private']), 'code');
	}

	/**
	 * Codes of the modules that are installed but disabled.
	 */
	public static function disabledCodes(): array
	{
		// Ask once per module, not once per event
		$disabled = array_filter(array_unique(array_column(self::owners(), 'source')), fn ($source) => !self::isActive($source));

		return $disabled ? array_column(array_filter(self::owners(), fn ($owner) => in_array($owner['source'], $disabled, true)), 'code') : [];
	}

	public static function isActive(string $source): bool
	{
		return $source === self::CORE || Module::isEnabled($source);
	}

	/**
	 * Groups for the admin screens: Core first, then the enabled modules that have events.
	 * ['Core' => ['title' => 'System Notifications', 'codes' => [...]], ...]
	 */
	public static function groups(): array
	{
		$groups = [];
		foreach (array_keys(self::sources()) as $source) {
			if (!self::isActive($source)) {
				continue;
			}
			$codes = self::codes($source);
			if ($source !== self::CORE && !$codes) {
				continue;
			}
			$groups[$source] = [
				'title' => $source === self::CORE
					? __('common.system_notifications')
					: __('common.module_notifications', ['module' => self::label($source)]),
				'codes' => $codes,
			];
		}

		return $groups;
	}

	/**
	 * One event as declared in its file. Used when the row is missing in the database.
	 */
	public static function event(string $code): ?array
	{
		$owner = self::owners()[strtoupper($code)] ?? null;

		return $owner ? (self::eventsFile($owner['source'])['events'][$owner['code']] ?? null) : null;
	}

	/**
	 * Placeholder files of Core and the enabled modules:
	 * ['models' => ['SolarMitra' => ['Lead' => ['class', 'with', 'where', 'placeholders']]], 'also_notify' => ['SolarMitra' => callable], 'push' => ['SolarMitra' => callable]]
	 */
	public static function definitions(): array
	{
		if (self::$definitions !== null) {
			return self::$definitions;
		}

		$result = ['models' => [], 'also_notify' => [], 'push' => []];
		foreach (self::sources() as $source => $base) {
			if (!self::isActive($source)) {
				continue;
			}
			$file = self::load(self::placeholdersPath($source, $base));

			$result['models'][$source] = $file['models'] ?? [];
			foreach (['also_notify', 'push'] as $hook) {
				if (!empty($file[$hook])) {
					$result[$hook][$source] = $file[$hook];
				}
			}
		}

		return self::$definitions = $result;
	}

	/**
	 * Definition of one table_model for an event of $source. Two modules may use the same name
	 * (Core and SolarMitra both have Contact): the event's own module comes first, then Core.
	 */
	public static function definition(string $model, string $source = self::CORE): array
	{
		return self::definitions()['models'][self::modelSource($model, $source)][$model] ?? [];
	}

	/**
	 * Who defines the table_model: the event's own module, then Core, then any other module.
	 */
	public static function modelSource(string $model, string $source = self::CORE): string
	{
		$models = self::definitions()['models'];
		foreach (array_unique(array_merge([$source, self::CORE], array_keys($models))) as $name) {
			if (isset($models[$name][$model])) {
				return $name;
			}
		}

		return $source;
	}

	/**
	 * "SolarMitra" => "Solar Mitra", "BlogCategory" => "Blog Category".
	 */
	public static function label(string $name): string
	{
		return preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', $name);
	}

	/**
	 * Help text with the placeholders of one model, shown beside the template editor.
	 */
	public static function describe(string $model, string $source = self::CORE): string
	{
		// Read the module's own file directly: during an install the module may not be enabled yet.
		$file = self::load(self::placeholdersPath($source, self::sources()[$source] ?? base_path('Modules/'.$source)));
		$definition = $file['models'][$model] ?? self::definition($model);

		$lines = ['<b>'.e($model).' Configuration </b>', '#USERNAME#: Username can display with this placeholder.'];
		foreach ($definition['placeholders'] ?? [] as $token => $placeholder) {
			if ($token !== '#USERNAME#') {
				$lines[] = $token.': '.e($placeholder['guideline'] ?? '');
			}
		}

		return implode('<br />', $lines);
	}

	/**
	 * Forget everything kept in memory and in the cache.
	 */
	public static function flush(): void
	{
		self::$owners = null;
		self::$definitions = null;
		Cache::forget(self::OWNERS_CACHE_KEY);
		Notification::flushLookups();
	}

	/**
	 * Core and all installed modules: ['Core' => path, 'SolarMitra' => path, ...]
	 */
	private static function sources(): array
	{
		$sources = [self::CORE => base_path()];
		foreach (Module::all() as $module) {
			$sources[$module->getName()] = $module->getPath();
		}

		return $sources;
	}

	private static function placeholdersPath(string $source, string $base): string
	{
		return $source === self::CORE ? app_path('Support/notification_placeholders.php') : $base.'/notifications.php';
	}

	private static function eventsPath(string $source, string $base): string
	{
		return $source === self::CORE
			? database_path('seeders/notification_events.php')
			: $base.'/Database/Seeders/notification_events.php';
	}

	private static function eventsFile(string $source): array
	{
		$base = self::sources()[$source] ?? base_path('Modules/'.$source);
		$file = self::load(self::eventsPath($source, $base));

		return ['events' => $file['events'] ?? [], 'fixes' => $file['fixes'] ?? []];
	}

	/**
	 * A broken file of one module must not stop the notifications of the others.
	 */
	private static function load(string $path): array
	{
		if (!is_file($path)) {
			return [];
		}
		try {
			$content = require $path;

			return is_array($content) ? $content : [];
		} catch (\Throwable $e) {
			Log::error('Notification file could not be read', ['file' => $path, 'error' => $e->getMessage()]);

			return [];
		}
	}
}
