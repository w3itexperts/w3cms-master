<?php

namespace App\Http\Controllers\Admin;

use Nwidart\Modules\Facades\Module;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Support\MarketplaceEngagementClient;
use App\Support\MarketplaceLifecycleReporter;
use App\Support\ModuleDependencies;
use App\Support\ModuleKind;
use App\Support\NotificationInstaller;
use File;
use ZipArchive;

class ModulesController extends Controller
{
	/**
	 * Modules that cannot be disabled / deleted.
	 * (Core modules list - to be discussed later)
	 */
	protected $protectedModules = ['CustomField'];

	/**
	 * Last modules API error message (set by getApiModules).
	 */
	protected $apiError = null;

	/**
	 * Last cache key used by liveVersions(), so install/delete can forget it
	 * even when the slug-set hash later changes.
	 */
	private const LIVE_VERSIONS_LAST_KEY = 'modules.live_versions.last_key';

	/**
	 * List all installed modules (nwidart), ordered by module.json "priority".
	 * Supports filters (search/type/status) on normal GET and via AJAX JSON.
	 */
	public function index(Request $request)
	{
		$page_title       = __('Modules');
		$all              = collect(Module::all());
		$protectedModules = $this->protectedModules;

		$search = trim((string) $request->get('search'));
		$type   = (string) $request->get('type');
		$status = (string) $request->get('status');

		$updateInfo = $this->installedUpdateInfo($all);
		$dependencySummaries = ModuleDependencies::installedSummaries();

		$modules = $all->filter(function ($module) use ($search, $type, $status, $all) {
			if ($search !== '') {
				$haystack = mb_strtolower($module->getName() . ' ' . $module->getDescription());
				if (mb_strpos($haystack, mb_strtolower($search)) === false) {
					return false;
				}
			}
			if ($type !== '') {
				$kind = ModuleKind::kind($module, $this->protectedModules);
				$wanted = $type === 'standard' ? ModuleKind::MODULE : $type;
				$matches = $wanted === ModuleKind::PARENT
					? ModuleKind::isParent($module, $all)
					: $kind === $wanted;
				if (! $matches) {
					return false;
				}
			}
			if ($status !== '' && ($status === 'active') !== $module->isEnabled()) {
				return false;
			}
			return true;
		})->values();

		$activeCount = $all->filter(function ($module) {
			return $module->isEnabled();
		})->count();
		$stats = [
			'total'    => count($all),
			'active'   => $activeCount,
			'inactive' => count($all) - $activeCount,
			'core'     => $all->filter(fn ($module) => ModuleKind::kind($module, $this->protectedModules) === ModuleKind::CORE)->count(),
			'addon'    => $all->filter(fn ($module) => ModuleKind::kind($module, $this->protectedModules) === ModuleKind::ADDON)->count(),
		];
		$count = count($modules);

		if ($request->ajax()) {
			return response()->json([
				'table_html' => view('admin.modules.list_view', [
					'modules'          => $modules,
					'protectedModules' => $protectedModules,
					'updateInfo'       => $updateInfo,
					'dependencySummaries' => $dependencySummaries,
				])->render(),
				'count_text' => $count . ($count === 1 ? __(' module found') : __(' modules found')),
				'stats'      => $stats,
				'empty'      => $count === 0,
			]);
		}

		return view('admin.modules.index', [
			'page_title'       => $page_title,
			'modules'          => $modules,
			'protectedModules' => $protectedModules,
			'updateInfo'       => $updateInfo,
			'dependencySummaries' => $dependencySummaries,
			'stats'            => $stats,
			'count'            => $count,
			'filters'          => [
				'search' => $search,
				'type'   => $type,
				'status' => $status,
			],
		]);
	}

	/**
	 * Enable a module: admin/modules/enable?module=Name
	 */
	public function enable(Request $request)
	{
		$name = $request->get('module');

		if ($name && Module::find($name)) {
			$report = $this->dependencyReport(Module::find($name), 'activate');
			if ($report['errors']) {
				return $this->dependencyFailure($request, $report['errors']);
			}
			Module::enable($name);
			MarketplaceLifecycleReporter::report('enabled', Module::find($name), 'active');
			if ($request->ajax()) {
				return response()->json(['success' => true, 'message' => __('Module enabled successfully.')]);
			}
			return redirect()->back()->with('success', __('Module enabled successfully.'));
		}

		if ($request->ajax()) {
			return response()->json(['success' => false, 'message' => __('Module not found.')]);
		}
		return redirect()->back()->with('error', __('Module not found.'));
	}

	/**
	 * Disable a module: admin/modules/disable?module=Name
	 */
	public function disable(Request $request)
	{
		$name = $request->get('module');

		if ($name && in_array($name, $this->protectedModules)) {
			if ($request->ajax()) {
				return response()->json(['success' => false, 'message' => __('This module cannot be disabled.')]);
			}
			return redirect()->back()->with('error', __('This module cannot be disabled.'));
		}

		if ($name && Module::find($name)) {
			$report = $this->dependencyReport(Module::find($name), 'deactivate');
			if ($report['errors']) {
				return $this->dependencyFailure($request, $report['errors']);
			}
			Module::disable($name);
			MarketplaceLifecycleReporter::report('disabled', Module::find($name), 'disabled');
			if ($request->ajax()) {
				return response()->json(['success' => true, 'message' => __('Module disabled successfully.')]);
			}
			return redirect()->back()->with('success', __('Module disabled successfully.'));
		}

		if ($request->ajax()) {
			return response()->json(['success' => false, 'message' => __('Module not found.')]);
		}
		return redirect()->back()->with('error', __('Module not found.'));
	}

	/**
	 * Delete a module: admin/modules/delete?module=Name
	 * Protected modules and enabled modules are blocked.
	 */
	public function delete(Request $request)
	{
		$name = $request->get('module');

		if ($name && in_array($name, $this->protectedModules)) {
			if ($request->ajax()) {
				return response()->json(['success' => false, 'message' => __('This module cannot be deleted.')]);
			}
			return redirect()->back()->with('error', __('This module cannot be deleted.'));
		}

		if ($name && Module::find($name)) {
			if (Module::isEnabled($name)) {
				if ($request->ajax()) {
					return response()->json(['success' => false, 'message' => __('Please disable the module before deleting it.')]);
				}
				return redirect()->back()->with('error', __('Please disable the module before deleting it.'));
			}

			$module = Module::find($name);
			$report = $this->dependencyReport($module, 'delete');
			if ($report['errors']) {
				return $this->dependencyFailure($request, $report['errors']);
			}
			$slug = trim((string) $module->get('slug'));
			$version = trim((string) $module->get('version'));
			$this->deleteModule($name);
			MarketplaceLifecycleReporter::reportIdentity('uninstalled', $slug, $version, 'uninstalled');
			$this->forgetMarketplaceVersionCache();
			if ($request->ajax()) {
				return response()->json(['success' => true, 'message' => __('Module deleted successfully.')]);
			}
			return redirect()->back()->with('success', __('Module deleted successfully.'));
		}

		if ($request->ajax()) {
			return response()->json(['success' => false, 'message' => __('Something went wrong with deleting module.')]);
		}
		return redirect()->back()->with('error', __('Something went wrong with deleting module.'));
	}

	/**
	 * Delete the module folder, then its notification events, templates and history.
	 * The event codes are in the module's own files, so they are read before the folder goes.
	 */
	private function deleteModule(string $name): void
	{
		$codes = NotificationInstaller::codes($name);
		Module::delete($name);

		if (! File::isDirectory($this->installedModulePath($name))) {
			try {
				NotificationInstaller::deleteEvents($codes);
			} catch (\Throwable $e) {
				Log::error('Notification events of a deleted module could not be removed', ['module' => $name, 'error' => $e->getMessage()]);
			}
		}
	}

	/**
	 * Confirm popup fragments: server-rendered views loaded via AJAX
	 * into the layout's #AjaxModalBoxXl modal (target ajax pattern).
	 */
	public function confirm_enable(Request $request)
	{
		return $this->moduleConfirmView($request, 'admin.modules.modal_enable');
	}

	public function confirm_disable(Request $request)
	{
		$name   = $request->get('module');
		$module = $name ? Module::find($name) : null;

		if (!$module) {
			return view('admin.modules.modal_error', ['name' => $name ?: '']);
		}

		$report = $this->dependencyReport($module, 'deactivate');

		return view('admin.modules.modal_disable', [
			'module'           => $module,
			'protectedModules' => $this->protectedModules,
			'dependents'       => [],
			'dependencyErrors' => $report['errors'],
			'dependencyWarnings' => $report['warnings'],
		]);
	}

	public function confirm_delete(Request $request)
	{
		return $this->moduleConfirmView($request, 'admin.modules.modal_delete');
	}

	public function confirm_update(Request $request)
	{
		$name   = $request->get('module');
		$module = $name ? Module::find($name) : null;

		if (!$module) {
			return view('admin.modules.modal_error', ['name' => $name ?: '']);
		}

		$slug = trim((string) $module->get('slug'));
		$resolved = $slug !== '' ? $this->resolveByMarketplaceSlug($slug) : null;
		$identityOk = $this->isResolvedModule($resolved) && $resolved->getName() === $module->getName();

		$storeModule = $identityOk ? $this->fetchAppDetail($slug) : null;
		$publishedFromStore = $storeModule ? $this->marketplacePublishedVersion($storeModule) : '';
		$publishedFromLive = trim((string) $request->get('published_version', ''));

		if ($publishedFromStore !== '') {
			$updateInfo = $this->updateInfoFromPublishedVersion($module, $publishedFromStore);
		} elseif ($publishedFromLive !== '') {
			$updateInfo = $this->updateInfoFromPublishedVersion($module, $publishedFromLive);
		} else {
			$updateInfo = $this->cachedInstalledUpdateInfoFor($module);
		}

		$state = (string) ($updateInfo['state'] ?? 'unknown');
		$canUpdate = $identityOk && $state !== 'current';
		if ($canUpdate && is_array($storeModule) && trim((string) ($storeModule['package'] ?? '')) === '') {
			$canUpdate = false;
		}

		$dependencyErrors = [];
		$dependencyWarnings = [];
		$dependencyRows = [];
		$proposed = $publishedFromStore !== '' ? $publishedFromStore : $publishedFromLive;
		if ($proposed !== '') {
			$manifest = $module->json()->getAttributes();
			$manifest = is_array($manifest) ? $manifest : [];
			$manifest['version'] = $proposed;
			$reconcileErrors = [];
			if (is_array($storeModule)) {
				$reconciled = ModuleDependencies::reconcile(
					$manifest,
					is_array($storeModule['dependencies'] ?? null) ? $storeModule['dependencies'] : [],
					$storeModule['parent_slug'] ?? null
				);
				$manifest = $reconciled['manifest'];
				$reconcileErrors = $reconciled['errors'];
			}
			$report = ModuleDependencies::guard('update', $manifest);
			$dependencyErrors = array_values(array_unique(array_merge($reconcileErrors, $report['errors'])));
			$dependencyWarnings = $report['warnings'];
			$dependencyRows = $report['rows'];
			if ($dependencyErrors) {
				$canUpdate = false;
			}
		}

		return view('admin.modules.modal_update', [
			'module'           => $module,
			'protectedModules' => $this->protectedModules,
			'updateInfo'       => $updateInfo,
			'storeModule'      => $storeModule,
			'canUpdate'        => $canUpdate,
			'dependencyErrors' => $dependencyErrors,
			'dependencyWarnings' => $dependencyWarnings,
			'dependencyRows'   => $dependencyRows,
		]);
	}

	/**
	 * Server-rendered details drawer body for a module row.
	 */
	public function row_details(Request $request)
	{
		$name    = $request->get('module');
		$module  = $name ? Module::find($name) : null;

		return view('admin.modules.row_details', [
			'module'           => $module,
			'protectedModules' => $this->protectedModules,
			'updateInfo'       => $module ? $this->cachedInstalledUpdateInfoFor($module) : [],
		]);
	}

	/**
	 * Bulk action handler (activate/deactivate/delete) — AJAX JSON only.
	 * Protected modules are skipped; deleting an enabled module is skipped.
	 */
	public function bulk_action(Request $request)
	{
		$action = (string) $request->post('action');
		$names  = array_filter(array_map('trim', (array) $request->post('modules', [])));

		if (!$names) {
			return response()->json(['success' => false, 'message' => __('Select at least one module.')]);
		}

		if (!in_array($action, ['activate', 'deactivate', 'delete', 'update'], true)) {
			return response()->json(['success' => false, 'message' => __('Unknown bulk action.')]);
		}

		if ($action === 'update') {
			return response()->json(['success' => false, 'message' => __('Module updates are not available yet.')]);
		}

		$enabled = $disabled = $deleted = $skipped = 0;
		$blocked = [];

		foreach ($names as $name) {
			$module = Module::find($name);

			if (!$module || in_array($name, $this->protectedModules)) {
				$skipped++;
				continue;
			}

			if ($action === 'activate') {
				if ($module->isEnabled()) {
					$skipped++;
					continue;
				}
				$report = $this->dependencyReport($module, 'activate');
				if ($report['errors']) {
					$skipped++;
					$blocked[] = $report['errors'][0];
					continue;
				}
				Module::enable($name);
				$enabled++;
			} elseif ($action === 'deactivate') {
				if (!$module->isEnabled()) {
					$skipped++;
					continue;
				}
				$report = $this->dependencyReport($module, 'deactivate');
				if ($report['errors']) {
					$skipped++;
					$blocked[] = $report['errors'][0];
					continue;
				}
				Module::disable($name);
				$disabled++;
			} else { // delete
				if ($module->isEnabled()) {
					$skipped++;
					continue;
				}
				$report = $this->dependencyReport($module, 'delete');
				if ($report['errors']) {
					$skipped++;
					$blocked[] = $report['errors'][0];
					continue;
				}
				$this->deleteModule($name);
				$deleted++;
			}
		}

		if ($deleted > 0) {
			$this->forgetMarketplaceVersionCache();
		}

		$parts = [];
		if ($enabled)  $parts[] = $enabled . __(' enabled');
		if ($disabled) $parts[] = $disabled . __(' deactivated');
		if ($deleted)  $parts[] = $deleted . __(' deleted');
		if ($skipped)  $parts[] = $skipped . __(' skipped');

		$changed = $enabled + $disabled + $deleted;
		$message = $parts
			? implode(', ', $parts) . '.'
			: __('No modules were changed.');
		if ($blocked) {
			$message = trim($message.' '.$blocked[0]);
		}

		return response()->json(['success' => $changed > 0, 'message' => $message]);
	}

	/**
	 * Persist the per-module auto-update preference into module.json.
	 * POST admin/modules/auto_update  {module, auto: 0|1}
	 * Returns JSON {success, message}
	 */
	public function auto_update(Request $request)
	{
		$name = trim((string) $request->post('module'));
		$auto = (string) $request->post('auto');

		if ($name === '' || !in_array($auto, ['0', '1'], true)) {
			return response()->json(['success' => false, 'message' => __('Invalid auto update request.')]);
		}

		$module = Module::find($name);
		if (!$module) {
			return response()->json(['success' => false, 'message' => __('Module not found.')]);
		}

		$file = $module->getPath() . '/module.json';
		$json = json_decode((string) file_get_contents($file), true);
		if (!is_array($json)) {
			return response()->json(['success' => false, 'message' => __('Invalid module package: invalid module.json.')]);
		}

		$json['auto_update'] = $auto === '1';
		$encoded = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		if ($encoded === false || file_put_contents($file, $encoded) === false) {
			return response()->json(['success' => false, 'message' => __('Could not save the auto update preference.')]);
		}

		return response()->json([
			'success' => true,
			'message' => $auto === '1'
				? __('Auto update enabled for :module.', ['module' => $name])
				: __('Auto update disabled for :module.', ['module' => $name]),
		]);
	}

	/**
	 * Resolve a module by ?module=Name and render a confirm popup fragment;
	 * missing modules render the shared not-found fragment instead.
	 */
	private function moduleConfirmView(Request $request, string $view)
	{
		$name   = $request->get('module');
		$module = $name ? Module::find($name) : null;

		if (!$module) {
			return view('admin.modules.modal_error', ['name' => $name ?: '']);
		}

		$operation = match ($view) {
			'admin.modules.modal_enable' => 'activate',
			'admin.modules.modal_delete' => 'delete',
			default => null,
		};
		$report = $operation ? $this->dependencyReport($module, $operation) : ['errors' => [], 'warnings' => []];

		return view($view, [
			'module'           => $module,
			'protectedModules' => $this->protectedModules,
			'dependencyErrors' => $report['errors'],
			'dependencyWarnings' => $report['warnings'],
		]);
	}

	/**
	 * Module store page + search AJAX + zip upload install.
	 */
	public function add_module(Request $request)
	{
		$page_title      = __('Add Module');
		$modules         = $this->getApiModules();
		$installed_module = null;
		$install_error    = null;
		$api_error        = $this->apiError;

		if ($request->isMethod('post')) {
			if ($request->has('search_apps') || $request->has('keyword') || $request->has('filter')) {
				$search = (string) $request->input('search_apps');
				$keyword = $request->input('keyword');
				$filter  = $request->input('filter');

				$query = [
					'search_apps' => $search,
					'keyword'     => $keyword,
					'filter'      => $filter,
				];

				// API only searches title/keywords/tags - author search is refined locally.
				if ($keyword === 'author') {
					$query['search_apps'] = null;
				}

				$modules    = $this->getApiModules($query);
				$modules    = $this->refineApiModules($modules, $search, $keyword, $filter);
				$api_error  = $this->apiError;

				return view('admin.modules.ajax_module', compact('modules', 'api_error'));
			}
		}

		return view('admin.modules.add_module', compact('page_title', 'modules', 'installed_module', 'install_error', 'api_error'));
	}

	/**
	 * Upload module page (placeholder - real upload UI + validation comes later).
	 */
	public function upload_module(Request $request)
	{
		$page_title = __('Upload Module');

		return view('admin.modules.upload_module', compact('page_title'));
	}

	/**
	 * AJAX install from store (download zip by package URL).
	 * Returns JSON {success, message, view_url}
	 */
	/**
	 * AJAX install from the store. With stage/token it advances the install
	 * one real step per request; without them it runs the whole pipeline (legacy).
	 * Returns JSON {success, stage, token, message, view_url?}
	 */
	public function install_module(Request $request)
	{
		$request->validate([
			'package'     => 'required|url',
			'module_name' => 'required|string',
			'stage'       => 'nullable|integer|min:1|max:8',
			'token'       => 'nullable|string|max:64',
		]);

		$staged = $request->has('stage');
		$token  = trim((string) $request->input('token'));
		$state  = null;

		try {
			if (!$staged) {
				// Legacy single request: run all 8 stages in one go.
				$state = $this->stageDownload($request);
				for ($stage = 2; $stage <= 8; $stage++) {
					$state = $this->advanceInstall($state, $stage);
				}
				$this->forgetMarketplaceVersionCache();
				$this->stateForget($state, $state['token'], true);
				return response()->json([
					'success'  => true,
					'message'  => $state['lastMessage'],
					'view_url' => route('modules.admin.index'),
				]);
			}

			$stage = (int) $request->input('stage');

			if ($stage === 1 && $token === '') {
				$state = $this->stageDownload($request);
				return response()->json([
					'success' => true,
					'stage'   => 1,
					'token'   => $state['token'],
					'message' => $state['lastMessage'],
				]);
			}

			$state = $this->stateLoad($token);
			if ($state === null) {
				throw new \Exception(__('Installation session expired. Please start again.'));
			}
			if ($stage !== ((int) $state['stageDone']) + 1) {
				throw new \Exception(__('Unexpected installation step.'));
			}

			$state   = $this->advanceInstall($state, $stage);
			$payload = [
				'success' => true,
				'stage'   => $stage,
				'token'   => $state['token'],
				'message' => $state['lastMessage'],
			];
			if ($stage === 8) {
				$payload['view_url'] = route('modules.admin.index');
				$this->forgetMarketplaceVersionCache();
				$this->stateForget($state, $state['token'], true);
			}
			return response()->json($payload);
		} catch (\Throwable $e) {
			$this->stateForget($state, $state['token'] ?? $token, true);
			return response()->json([
				'success' => false,
				'message' => $e->getMessage(),
				'stage'   => $staged ? (int) $request->input('stage') : 0,
			]);
		}
	}

	/**
	 * Staged update of an already-installed module from the marketplace.
	 * Accepts only the local module name. Package URL and published version
	 * are loaded from AppManager, never from the browser.
	 */
	public function update_module(Request $request)
	{
		$request->validate([
			'module' => 'required|string',
			'stage'  => 'nullable|integer|min:1|max:8',
			'token'  => 'nullable|string|max:64',
		]);

		$staged = $request->has('stage');
		$token  = trim((string) $request->input('token'));
		$state  = null;

		try {
			if (!$staged) {
				$state = $this->stageUpdateDownload($request);
				for ($stage = 2; $stage <= 8; $stage++) {
					$state = $this->advanceUpdate($state, $stage);
				}
				$version = (string) ($state['publishedVersion'] ?? '');
				$this->finishUpdateState($state, true);

				return response()->json([
					'success'  => true,
					'message'  => $state['lastMessage'],
					'version'  => $version,
					'view_url' => route('modules.admin.index'),
				]);
			}

			$stage = (int) $request->input('stage');

			if ($stage === 1 && $token === '') {
				$state = $this->stageUpdateDownload($request);

				return response()->json([
					'success' => true,
					'stage'   => 1,
					'token'   => $state['token'],
					'message' => $state['lastMessage'],
				]);
			}

			$state = $this->stateLoad($token);
			if ($state === null || ($state['mode'] ?? '') !== 'update') {
				throw new \Exception(__('Update session expired. Please start again.'));
			}
			if ($stage !== ((int) $state['stageDone']) + 1) {
				throw new \Exception(__('Unexpected update step.'));
			}
			$this->assertUpdateLock($state);

			$state   = $this->advanceUpdate($state, $stage);
			$payload = [
				'success' => true,
				'stage'   => $stage,
				'token'   => $state['token'],
				'message' => $state['lastMessage'],
			];
			if ($stage === 8) {
				$payload['view_url'] = route('modules.admin.index');
				$payload['version']  = (string) ($state['publishedVersion'] ?? '');
				$this->finishUpdateState($state, true);
			}

			return response()->json($payload);
		} catch (\Throwable $e) {
			$latest = $this->mergeUpdateStateForRollback($state, $token);
			$rollback = $this->rollbackUpdate($latest);

			return response()->json([
				'success' => false,
				'message' => trim($e->getMessage().($rollback !== '' ? ' '.$rollback : '')),
				'stage'   => $staged ? (int) $request->input('stage') : 0,
			]);
		}
	}

	/**
	 * Sort and unique non-empty marketplace slugs for the version cache key.
	 *
	 * @param  list<string>  $slugs
	 * @return list<string>
	 */
	private function normalizeMarketplaceSlugs(array $slugs): array
	{
		$slugs = array_values(array_unique(array_filter(array_map('trim', $slugs), function ($slug) {
			return $slug !== '';
		})));
		sort($slugs, SORT_STRING);

		return $slugs;
	}

	/**
	 * @param  iterable<mixed>  $modules
	 * @return array<string, int>
	 */
	private function marketplaceSlugCounts($modules): array
	{
		$counts = [];
		foreach ($modules as $module) {
			$slug = trim((string) $module->get('slug'));
			if ($slug === '') {
				continue;
			}
			$counts[$slug] = ($counts[$slug] ?? 0) + 1;
		}

		return $counts;
	}

	private function liveVersionsCacheKey(array $slugs): string
	{
		return 'modules.live_versions.'.sha1(implode('|', $this->normalizeMarketplaceSlugs($slugs)));
	}

	/**
	 * Forget the Installed Modules marketplace version cache.
	 * Call after successful install or delete, and from the future update workflow.
	 */
	private function forgetMarketplaceVersionCache(): void
	{
		$last = Cache::pull(self::LIVE_VERSIONS_LAST_KEY);
		if (is_string($last) && $last !== '') {
			Cache::forget($last);
		}

		$slugs = [];
		foreach (Module::all() as $module) {
			$slugs[] = trim((string) $module->get('slug'));
		}
		Cache::forget($this->liveVersionsCacheKey($slugs));
	}

	/**
	 * Published marketplace versions for the given marketplace slugs.
	 * One batched POST when the 5-minute cache is missing or expired.
	 * Returns null on timeout / invalid response so callers never invent updates.
	 *
	 * @param  list<string>  $slugs
	 * @return array<string, string>|null
	 */
	private function liveVersions(array $slugs): ?array
	{
		$slugs = $this->normalizeMarketplaceSlugs($slugs);
		if ($slugs === []) {
			return [];
		}

		$key = $this->liveVersionsCacheKey($slugs);

		try {
			$versions = Cache::remember($key, now()->addMinutes(5), function () use ($slugs) {
				$url = preg_replace('/\/modules$/', '/module_versions', config('constants.modules_api'));
				$response = Http::withHeaders([
					'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.11; rv:41.0) Gecko/20100101 Firefox/41.0',
				])->timeout(8)->post($url, ['slugs' => $slugs]);

				if ($response->failed()) {
					throw new \Exception('HTTP ' . $response->status());
				}
				$data = $response->json();
				if (! is_array($data) || empty($data['success']) || ! is_array($data['versions'] ?? null)) {
					throw new \Exception(is_array($data) ? ($data['message'] ?? 'Invalid response payload.') : 'Invalid response payload.');
				}

				$versions = [];
				foreach ($data['versions'] as $slug => $version) {
					$versions[(string) $slug] = trim((string) $version);
				}

				return $versions;
			});
			Cache::put(self::LIVE_VERSIONS_LAST_KEY, $key, now()->addMinutes(5));

			return is_array($versions) ? $versions : null;
		} catch (\Throwable $e) {
			Log::warning('Modules live versions request failed.', ['error' => $e->getMessage()]);

			return null;
		}
	}

	/**
	 * Cache-only version map. Never hits AppManager.
	 *
	 * @param  list<string>  $slugs
	 * @return array<string, string>|null
	 */
	private function cachedLiveVersions(array $slugs): ?array
	{
		$slugs = $this->normalizeMarketplaceSlugs($slugs);
		if ($slugs === []) {
			return [];
		}

		$cached = Cache::get($this->liveVersionsCacheKey($slugs));

		return is_array($cached) ? $cached : null;
	}

	private function isComparableVersion(string $version): bool
	{
		return (bool) preg_match('/^\d+\.\d+(\.\d+){0,2}(-[0-9A-Za-z\.-]+)?$/', $version);
	}

	/**
	 * Update state for one module: available | current | unknown.
	 * available = published version is strictly newer than local module.json.
	 */
	private function updateState($module, ?array $versions): string
	{
		if ($versions === null) {
			return 'unknown';
		}
		$marketplaceSlug = trim((string) $module->get('slug'));
		if ($marketplaceSlug === '') {
			return 'unknown';
		}
		$local = trim((string) $module->get('version'));
		$live  = trim((string) ($versions[$marketplaceSlug] ?? ''));
		if (! $this->isComparableVersion($local) || ! $this->isComparableVersion($live)) {
			return 'unknown';
		}

		return version_compare($live, $local, '>') ? 'available' : 'current';
	}

	/**
	 * @return array{update_available: bool, published_version: string, installed_version: string, state: string}
	 */
	private function emptyUpdateInfo($module): array
	{
		return [
			'update_available'  => false,
			'published_version' => '',
			'installed_version' => trim((string) $module->get('version')),
			'state'             => 'unknown',
		];
	}

	/**
	 * @param  iterable<mixed>  $modules
	 * @param  array<string, string>|null  $versions
	 * @param  array<string, int>  $slugCounts
	 * @return array<string, array{update_available: bool, published_version: string, installed_version: string, state: string}>
	 */
	private function mapInstalledUpdateInfo($modules, ?array $versions, array $slugCounts): array
	{
		$out = [];
		foreach ($modules as $module) {
			$info = $this->emptyUpdateInfo($module);
			$slug = trim((string) $module->get('slug'));
			if ($slug === '' || ($slugCounts[$slug] ?? 0) !== 1 || $versions === null) {
				$out[$module->getName()] = $info;
				continue;
			}
			$state = $this->updateState($module, $versions);
			$info['state'] = $state;
			$info['published_version'] = trim((string) ($versions[$slug] ?? ''));
			$info['update_available'] = $state === 'available';
			$out[$module->getName()] = $info;
		}

		return $out;
	}

	/**
	 * Batch lookup for Installed Modules. Collects slugs from every installed
	 * module before filters. Fetches AppManager only on cache miss/expiry.
	 *
	 * @param  iterable<mixed>  $modules
	 * @return array<string, array{update_available: bool, published_version: string, installed_version: string, state: string}>
	 */
	private function installedUpdateInfo($modules): array
	{
		$slugCounts = $this->marketplaceSlugCounts($modules);
		$versions = $this->liveVersions(array_keys($slugCounts));

		return $this->mapInstalledUpdateInfo($modules, $versions, $slugCounts);
	}

	/**
	 * Installed details/confirm: cache only. Missing/expired cache = no update UI.
	 *
	 * @return array{update_available: bool, published_version: string, installed_version: string, state: string}
	 */
	private function cachedInstalledUpdateInfoFor($module): array
	{
		$all = Module::all();
		$slugCounts = $this->marketplaceSlugCounts($all);
		$versions = $this->cachedLiveVersions(array_keys($slugCounts));
		$map = $this->mapInstalledUpdateInfo([$module], $versions, $slugCounts);

		return $map[$module->getName()] ?? $this->emptyUpdateInfo($module);
	}

	/**
	 * Live Modules confirm: compare against the published version from listing/detail.
	 * Does not require the Installed Modules version cache.
	 *
	 * @return array{update_available: bool, published_version: string, installed_version: string, state: string}
	 */
	private function updateInfoFromPublishedVersion($module, string $publishedVersion): array
	{
		$publishedVersion = trim($publishedVersion);
		$slug = trim((string) $module->get('slug'));
		$info = $this->emptyUpdateInfo($module);
		$info['published_version'] = $publishedVersion;

		$resolved = $slug !== '' ? $this->resolveByMarketplaceSlug($slug) : null;
		if (! $this->isResolvedModule($resolved) || $resolved->getName() !== $module->getName()) {
			return $info;
		}

		$versions = [$slug => $publishedVersion];
		$state = $this->updateState($module, $versions);
		$info['state'] = $state;
		$info['update_available'] = $state === 'available';

		return $info;
	}

	/**
	 * Published version already present on a Live listing/detail payload.
	 *
	 * @param  object|array<string, mixed>  $payload
	 */
	private function marketplacePublishedVersion($payload): string
	{
		if (is_array($payload)) {
			$version = trim((string) ($payload['version'] ?? ''));
			if ($version !== '') {
				return $version;
			}

			return trim((string) ($payload['latest_version'] ?? ''));
		}

		$version = trim((string) ($payload->version ?? ''));
		if ($version !== '') {
			return $version;
		}

		return trim((string) ($payload->latest_version ?? ''));
	}

	/**
	 * AJAX install from an uploaded zip.
	 * Legacy mode (no `stage`): single request, runs stages 2-8 inline.
	 * Staged mode (`stage` + `token`): one real step per request, mirrors
	 * install_module so the Upload Module page can inspect (2-4) before install (5-8).
	 * Returns JSON {success, stage, token, message, package?, deps?, view_url?}
	 */
	public function install_upload_module(Request $request)
	{
		$staged = $request->has('stage');

		if ($staged) {
			$request->validate([
				'stage' => 'required|integer|min:1|max:8',
				'token' => 'nullable|string|max:64',
			]);
		}
		if (!$staged || (int) $request->input('stage') === 1) {
			$request->validate([
				'module_zip' => ['required', 'file', new \App\Rules\SafeUpload('package')],
			]);
		}

		$token = trim((string) $request->input('token'));
		$state = null;

		try {
			$dir = storage_path('app/modules');
			if (!File::isDirectory($dir)) {
				File::makeDirectory($dir, 0755, true);
			}

			if (!$staged) {
				// Legacy single request: upload + run all 8 stages in one go.
				$token   = (string) Str::uuid();
				$zipPath = $dir . '/' . $token . '.zip';
				$request->file('module_zip')->move($dir, $token . '.zip');

				$this->assertZipMagic($zipPath, true);

				$state = [
					'token'       => $token,
					'slug'        => '',
					'package'     => '',
					'zipPath'     => $zipPath,
					'moduleName'  => '',
					'json'        => [],
					'fresh'       => false,
					'stageDone'   => 1,
					'createdAt'   => time(),
					'lastMessage' => __('Package received.'),
				];

				for ($stage = 2; $stage <= 8; $stage++) {
					$state = $this->advanceInstall($state, $stage);
				}
				$this->forgetMarketplaceVersionCache();
				$this->stateForget($state, $token, true);

				return response()->json([
					'success'  => true,
					'message'  => $state['lastMessage'],
					'view_url' => route('modules.admin.index'),
				]);
			}

			$stage = (int) $request->input('stage');

			if ($stage === 1 && $token === '') {
				$this->sweepStaging($dir);
				$token   = (string) Str::uuid();
				$zipPath = $dir . '/' . $token . '.zip';
				$request->file('module_zip')->move($dir, $token . '.zip');

				$this->assertZipMagic($zipPath, true);

				$state = [
					'token'       => $token,
					'slug'        => '',
					'package'     => '',
					'zipPath'     => $zipPath,
					'moduleName'  => '',
					'json'        => [],
					'fresh'       => false,
					'stageDone'   => 1,
					'createdAt'   => time(),
					'lastMessage' => __('Package received.'),
				];
				$this->stateSave($state);

				return response()->json([
					'success' => true,
					'stage'   => 1,
					'token'   => $token,
					'message' => $state['lastMessage'],
				]);
			}

			$state = $this->stateLoad($token);
			if ($state === null) {
				throw new \Exception(__('Installation session expired. Please start again.'));
			}
			if ($stage !== ((int) $state['stageDone']) + 1) {
				throw new \Exception(__('Unexpected installation step.'));
			}

			$state   = $this->advanceInstall($state, $stage);
			$payload = [
				'success' => true,
				'stage'   => $stage,
				'token'   => $state['token'],
				'message' => $state['lastMessage'],
			];
			if ($stage === 2) {
				$payload['package'] = [
					'name'       => $state['moduleName'],
					'json'       => $state['json'],
					'rawJson'    => (string) ($state['rawJson'] ?? ''),
					'entries'    => (array) ($state['entries'] ?? []),
					'entryCount' => (int) ($state['entryCount'] ?? 0),
					'size'       => is_file($state['zipPath']) ? (int) filesize($state['zipPath']) : 0,
				];
			}
			if ($stage === 4) {
				$payload['deps'] = $state['dependencySnapshot'] ?? ModuleDependencies::installationSnapshot(is_array($state['json'] ?? null) ? $state['json'] : []);
			}
			if ($stage === 8) {
				$payload['view_url'] = route('modules.admin.index');
				$this->forgetMarketplaceVersionCache();
				$this->stateForget($state, $state['token'], true);
			}
			return response()->json($payload);
		} catch (\Throwable $e) {
			$this->stateForget($state, $state['token'] ?? $token, true);
			return response()->json([
				'success' => false,
				'message' => $e->getMessage(),
				'stage'   => $staged ? (int) $request->input('stage') : 0,
			]);
		}
	}

	/**
	 * @return array{errors: list<string>, warnings: list<string>, rows: list<array<string, mixed>>}
	 */
	private function dependencyReport(object $module, string $operation): array
	{
		$json = method_exists($module, 'json') ? $module->json()->getAttributes() : [];

		return ModuleDependencies::guard($operation, is_array($json) ? $json : []);
	}

	/**
	 * @param  list<string>  $errors
	 */
	private function dependencyFailure(Request $request, array $errors)
	{
		$message = implode(' ', $errors);
		if ($request->ajax() || $request->wantsJson()) {
			return response()->json(['success' => false, 'message' => $message, 'errors' => array_values($errors)]);
		}

		return redirect()->back()->with('error', $message);
	}

	/**
	 * Drop abandoned staged uploads (state + zip) older than one hour.
	 */
	private function sweepStaging(string $dir): void
	{
		foreach (['*.zip', '*.json'] as $pattern) {
			foreach (File::glob($dir . '/' . $pattern) as $file) {
				if (@filemtime($file) < time() - 3600) {
					@unlink($file);
				}
			}
		}
	}

	/**
	 * Run one install stage (2-8) and persist the new progress.
	 * Stages throw on failure; state stays at the last completed step.
	 */
	private function advanceInstall(array $state, int $stage): array
	{
		switch ($stage) {
			case 2: $state = $this->stageValidate($state); break;
			case 3: $state = $this->stageCompatibility($state); break;
			case 4: $state = $this->stageDependencies($state); break;
			case 5: $state = $this->stageExtract($state); break;
			case 6: $state = $this->stageRegister($state); break;
			case 7: $state = $this->stageRefreshCache($state); break;
			case 8: $state = $this->stageFinalize($state); break;
			default: throw new \Exception(__('Unexpected installation step.'));
		}
		$state['stageDone'] = $stage;
		$this->stateSave($state);
		return $state;
	}

	private function statePath(string $token): string
	{
		return storage_path('app/modules/' . $token . '.json');
	}

	private function stateSave(array $state): void
	{
		File::put($this->statePath($state['token']), json_encode($state, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
	}

	private function stateLoad(string $token): ?array
	{
		if (!preg_match('/^[A-Za-z0-9\-]{8,64}$/', $token)) {
			return null;
		}
		$path  = $this->statePath($token);
		$state = File::isFile($path) ? json_decode((string) File::get($path), true) : null;
		if (!is_array($state) || !isset($state['stageDone'], $state['zipPath'], $state['token'])) {
			@unlink($path);
			return null;
		}
		if (time() - (int) ($state['createdAt'] ?? 0) > 900) {   // 15 min expiry
			$this->stateForget($state, $token, true);
			return null;
		}
		return $state;
	}

	private function stateForget(?array $state, string $token = '', bool $deleteZip = false): void
	{
		$token = $state['token'] ?? $token;
		if ($token === '') {
			return;
		}
		if ($deleteZip && !empty($state['zipPath']) && is_file($state['zipPath'])) {
			@unlink($state['zipPath']);
		}
		@unlink($this->statePath($token));
	}

	/**
	 * Download a marketplace ZIP into staging after host/size/magic checks.
	 *
	 * @return array{token: string, zipPath: string, package: string, host: string, size: int}
	 */
	private function downloadStorePackage(string $packageUrl, string $reason = 'install'): array
	{
		$parsed    = parse_url($packageUrl);
		$storeHost = strtolower((string) parse_url((string) config('constants.modules_api'), PHP_URL_HOST));
		$scheme    = strtolower($parsed['scheme'] ?? '');
		$host      = strtolower($parsed['host'] ?? '');

		if ($scheme !== 'https' || $host === '' || $host !== $storeHost) {
			throw new \Exception(__('Invalid package source: downloads are only allowed from :host.', ['host' => $storeHost]));
		}

		$dir = storage_path('app/modules');
		if (!File::isDirectory($dir)) {
			File::makeDirectory($dir, 0755, true);
		}

		$token   = (string) Str::uuid();
		$zipPath = $dir.'/'.$token.'.zip';

		try {
			$response = Http::connectTimeout(10)->timeout(60)
				->withHeaders(MarketplaceLifecycleReporter::packageDownloadHeaders($reason))
				->sink($zipPath)->get($packageUrl);
		} catch (\Throwable $e) {
			@unlink($zipPath);
			throw new \Exception(__('Could not download the package: :err', ['err' => $e->getMessage()]));
		}
		if ($response->failed()) {
			@unlink($zipPath);
			throw new \Exception(__('Package download failed (HTTP :code).', ['code' => $response->status()]));
		}
		if (!is_file($zipPath) || filesize($zipPath) === 0) {
			@unlink($zipPath);
			throw new \Exception(__('The downloaded package is empty.'));
		}
		if (filesize($zipPath) > 204800 * 1024) {
			@unlink($zipPath);
			throw new \Exception(__('The package exceeds the maximum allowed size.'));
		}
		$this->assertZipMagic($zipPath, true);

		return [
			'token'   => $token,
			'zipPath' => $zipPath,
			'package' => $packageUrl,
			'host'    => $host,
			'size'    => (int) filesize($zipPath),
		];
	}

	/**
	 * Stage 1: hardened download -> staging zip + install state.
	 */
	private function stageDownload(Request $request): array
	{
		$downloaded = $this->downloadStorePackage((string) $request->input('package'));
		$slug       = trim((string) $request->input('module_name'));

		$state = [
			'token'       => $downloaded['token'],
			'slug'        => $slug,
			'package'     => $downloaded['package'],
			'zipPath'     => $downloaded['zipPath'],
			'moduleName'  => '',
			'json'        => [],
			'fresh'       => false,
			'stageDone'   => 1,
			'createdAt'   => time(),
			'lastMessage' => __('Downloaded :size from :host.', [
				'size' => $this->humanSize($downloaded['size']),
				'host' => $downloaded['host'],
			]),
		];
		$this->stateSave($state);

		return $state;
	}

	/**
	 * Read ZIP layout + root module.json without mutating installed files.
	 *
	 * @return array{moduleName: string, json: array, rawJson: string, entries: list<string>, entryCount: int}
	 */
	private function inspectModuleZip(string $zipPath): array
	{
		// Structure checks (signature, single top folder, no "..", no absolute
		// paths, no symlinks, entry-count and unpacked-size caps) are shared with
		// theme and language packages.
		$checked    = \App\Support\ZipInspector::inspect($zipPath, [
			'label'          => 'module package',
			'folder_pattern' => '/^[A-Za-z0-9_][A-Za-z0-9_.\-]*$/',
		]);
		$moduleName = $checked['folder'];
		$entries    = $checked['entries'];

		$zip = new ZipArchive;
		if ($zip->open($zipPath) !== true) {
			throw new \Exception(__('Unable to open the module zip file.'));
		}

		try {

			$rawJson = $this->zipModuleJson($zip, $moduleName);
			if ($rawJson === null) {
				throw new \Exception(__('Invalid module package: module.json not found.'));
			}
			$json = json_decode((string) $rawJson, true);
			if (!is_array($json)) {
				throw new \Exception(__('Invalid module package: invalid module.json.'));
			}

			return [
				'moduleName' => $moduleName,
				'json'       => $json,
				'rawJson'    => (string) $rawJson,
				'entries'    => $entries,
				'entryCount' => $zip->numFiles,
			];
		} finally {
			$zip->close();
		}
	}

	/**
	 * Stage 2: ZIP structure + root manifest + already-installed guard.
	 */
	private function stageValidate(array $state): array
	{
		$inspected = $this->inspectModuleZip($state['zipPath']);
		if (Module::find($inspected['moduleName'])) {
			throw new \Exception(__('The module ":name" is already installed.', ['name' => $inspected['moduleName']]));
		}

		$state['moduleName']  = $inspected['moduleName'];
		$state['json']        = $inspected['json'];
		$state['rawJson']     = $inspected['rawJson'];
		$state['entries']     = $inspected['entries'];
		$state['entryCount']  = $inspected['entryCount'];
		$state['lastMessage'] = __('ZIP verified: :name (:count files), module.json is valid.', [
			'name'  => $inspected['moduleName'],
			'count' => $inspected['entryCount'],
		]);

		return $state;
	}

	/**
	 * Stage 3: PHP / W3CMS requirements from the parsed manifest.
	 */
	private function stageCompatibility(array $state): array
	{
		$errors = $this->requirementErrors($state['json']);
		if ($errors) {
			throw new \Exception(implode(' ', $errors));
		}

		$php   = trim((string) ($state['json']['requires_php'] ?? ''));
		$w3    = trim((string) ($state['json']['required_w3cms_version'] ?? ''));
		$parts = [];
		if ($php !== '') {
			$parts[] = 'PHP ' . PHP_VERSION . ' >= ' . $php;
		}
		if ($w3 !== '') {
			$parts[] = 'W3CMS ' . config('constants.version') . ' >= ' . $w3;
		}
		$state['lastMessage'] = $parts
			? implode('; ', $parts) . '.'
			: __('No PHP or W3CMS constraints declared.');
		return $state;
	}

	/**
	 * Stage 4: required, optional, and conflict dependencies, plus the parent.
	 * Marketplace detail is fetched once for this module when its slug is a marketplace slug.
	 */
	private function stageDependencies(array $state): array
	{
		$json = is_array($state['json'] ?? null) ? $state['json'] : [];
		$slug = trim((string) ($state['slug'] ?? ''));
		$reconcileErrors = [];
		$checked = $json;
		if ($slug !== '' && ModuleDependencies::isSlug($slug)) {
			$detail = $this->fetchAppDetail($slug);
			if (is_array($detail)) {
				$reconciled = ModuleDependencies::reconcile(
					$json,
					is_array($detail['dependencies'] ?? null) ? $detail['dependencies'] : [],
					$detail['parent_slug'] ?? null
				);
				$checked = $reconciled['manifest'];
				$reconcileErrors = $reconciled['errors'];
			}
		}

		$operation = (($state['mode'] ?? '') === 'update') ? 'update' : 'install';
		$report = ModuleDependencies::guard($operation, $checked);
		$errors = array_values(array_unique(array_merge($reconcileErrors, $report['errors'])));
		$state['dependencySnapshot'] = $report['rows'];
		if ($errors) {
			throw new \Exception(implode(' ', $errors));
		}

		$state['lastMessage'] = $report['warnings']
			? __('Dependencies were checked. :warnings', ['warnings' => implode(' ', $report['warnings'])])
			: __('Required modules, conflicts, and the parent module, when configured, are satisfied.');

		return $state;
	}

	/**
	 * Stage 5: extract into Modules/ with rollback of brand-new folders.
	 */
	private function stageExtract(array $state): array
	{
		$extractPath  = base_path('Modules/');
		$freshInstall = !File::isDirectory($extractPath . $state['moduleName']);

		$zip = new ZipArchive;
		if ($zip->open($state['zipPath']) !== true) {
			throw new \Exception(__('Unable to open the module zip file.'));
		}
		$extracted = $zip->extractTo($extractPath);
		$count     = $zip->numFiles;
		$zip->close();

		if (!$extracted || !File::exists($extractPath . $state['moduleName'] . '/module.json')) {
			if ($freshInstall && File::isDirectory($extractPath . $state['moduleName'])) {
				File::deleteDirectory($extractPath . $state['moduleName']);
			}
			throw new \Exception(__('Could not extract the module package.'));
		}

		@unlink($state['zipPath']);
		$state['fresh']       = $freshInstall;
		$state['lastMessage'] = __('Extracted :count files to /Modules/:name.', [
			'count' => $count,
			'name'  => $state['moduleName'],
		]);
		return $state;
	}

	/**
	 * Stage 6: enable + migrate; failure rolls a fresh module back out.
	 */
	private function stageRegister(array $state): array
	{
		$moduleName = $state['moduleName'];
		if (!Module::find($moduleName)) {
			throw new \Exception(__('Invalid module package: module.json not found.'));
		}

		Module::enable($moduleName);

		$exit = Artisan::call('module:migrate', ['module' => $moduleName]);
		if ($exit !== 0) {
			$output = Str::limit(Artisan::output(), 400);
			Module::disable($moduleName);
			if ($state['fresh']) {
				File::deleteDirectory(base_path('Modules/' . $moduleName));
			}
			throw new \Exception(__('Migration failed: :out', ['out' => $output]));
		}

		$state['lastMessage'] = __('Module enabled and database migrated.');
		return $state;
	}

	/**
	 * Stage 7: real cache refresh (install state is file-based so it survives).
	 */
	private function stageRefreshCache(array $state): array
	{
		Artisan::call('config:clear');
		Artisan::call('route:clear');
		Artisan::call('cache:clear');
		$state['lastMessage'] = __('Configuration, route and application caches cleared.');
		return $state;
	}

	/**
	 * Stage 8: seed (fresh only) + store install report + final verification.
	 */
	private function stageFinalize(array $state): array
	{
		$moduleName = $state['moduleName'];
		$warnings   = [];

		if ($state['fresh']) {
			$seederPath = base_path('Modules/' . $moduleName . '/Database/Seeders/' . Str::studly($moduleName) . 'DatabaseSeeder.php');
			if (File::exists($seederPath)) {
				$exit = Artisan::call('module:seed', ['module' => $moduleName]);
				if ($exit !== 0) {
					$warnings[] = __('Seeder failed: :out', ['out' => Str::limit(Artisan::output(), 300)]);
				}
			}
		}

		$installed = Module::find($moduleName);
		if (!$installed || !Module::isEnabled($moduleName)) {
			throw new \Exception(__('The module could not be registered after installation.'));
		}

		MarketplaceLifecycleReporter::report('installed', $installed, 'active');

		$state['lastMessage'] = __('Module installed successfully.') . ($warnings ? ' ' . implode(' ', $warnings) : '');
		return $state;
	}

	/**
	 * Run one update stage (2-8) and persist progress. Throws on failure.
	 */
	private function advanceUpdate(array $state, int $stage): array
	{
		switch ($stage) {
			case 2: $state = $this->stageUpdateValidate($state); break;
			case 3: $state = $this->stageCompatibility($state); break;
			case 4: $state = $this->stageDependencies($state); break;
			case 5: $state = $this->stageUpdateBackup($state); break;
			case 6: $state = $this->stageUpdateReplace($state); break;
			case 7: $state = $this->stageUpdateRegister($state); break;
			case 8: $state = $this->stageUpdateFinalize($state); break;
			default: throw new \Exception(__('Unexpected update step.'));
		}
		$state['stageDone'] = $stage;
		$this->stateSave($state);

		return $state;
	}

	/**
	 * Stage 1: resolve installed identity, fetch AppManager package, download ZIP.
	 */
	private function stageUpdateDownload(Request $request): array
	{
		$name = trim((string) $request->input('module'));
		$local = $name !== '' ? Module::find($name) : null;
		if (!$local) {
			throw new \Exception(__('Module not found.'));
		}

		$slug = trim((string) $local->get('slug'));
		if ($slug === '') {
			throw new \Exception(__('This module has no marketplace slug, so it cannot be updated from W3CMS.in.'));
		}

		$resolved = $this->resolveByMarketplaceSlug($slug);
		if (! $this->isResolvedModule($resolved) || $resolved->getName() !== $local->getName()) {
			throw new \Exception(__('Marketplace identity is missing or ambiguous for this module.'));
		}

		$store = $this->fetchAppDetail($slug);
		if (!$store) {
			throw new \Exception($this->apiError ?: __('Unable to fetch the published package from W3CMS.in.'));
		}

		$package = trim((string) ($store['package'] ?? ''));
		$published = $this->marketplacePublishedVersion($store);
		if ($package === '' || $published === '') {
			throw new \Exception(__('The marketplace did not return a published package for this module.'));
		}

		$installedVersion = trim((string) $local->get('version'));
		if ($this->updateState($local, [$slug => $published]) !== 'available') {
			throw new \Exception(__('No newer published version is available for this module.'));
		}

		$downloaded = $this->downloadStorePackage($package, 'update');
		$token = $downloaded['token'];
		try {
			$this->acquireUpdateLock($local->getName(), $token);
		} catch (\Throwable $e) {
			@unlink($downloaded['zipPath']);
			throw $e;
		}

		$state = [
			'mode'              => 'update',
			'token'             => $token,
			'slug'              => $slug,
			'package'           => $downloaded['package'],
			'zipPath'           => $downloaded['zipPath'],
			'moduleName'        => $local->getName(),
			'installedAlias'    => trim((string) $local->get('alias')),
			'installedVersion'  => $installedVersion,
			'publishedVersion'  => $published,
			'previousEnabled'   => $local->isEnabled(),
			'autoUpdate'        => (bool) $local->get('auto_update'),
			'json'              => [],
			'fresh'             => false,
			'backedUp'          => false,
			'filesReplaced'     => false,
			'migrated'          => false,
			'backupPath'        => '',
			'extractPath'       => '',
			'stageDone'         => 1,
			'createdAt'         => time(),
			'lastMessage'       => __('Downloaded :size from :host.', [
				'size' => $this->humanSize($downloaded['size']),
				'host' => $downloaded['host'],
			]),
		];
		try {
			$this->stateSave($state);
		} catch (\Throwable $e) {
			$this->releaseUpdateLock($state);
			@unlink($downloaded['zipPath']);
			throw $e;
		}

		return $state;
	}

	/**
	 * Stage 2: ZIP + identity + published version match + strictly newer.
	 */
	private function stageUpdateValidate(array $state): array
	{
		$inspected = $this->inspectModuleZip($state['zipPath']);
		$json = $inspected['json'];
		$folderName = $inspected['moduleName'];
		$expectedName = (string) $state['moduleName'];

		if ($folderName !== $expectedName) {
			throw new \Exception(__('Package folder ":got" does not match the installed module ":expected".', [
				'got'      => $folderName,
				'expected' => $expectedName,
			]));
		}

		$jsonName = trim((string) ($json['name'] ?? ''));
		$jsonAlias = trim((string) ($json['alias'] ?? ''));
		$jsonSlug = trim((string) ($json['slug'] ?? ''));
		if ($jsonName !== $expectedName) {
			throw new \Exception(__('Package module.json name does not match the installed module.'));
		}
		if ($jsonAlias !== (string) $state['installedAlias']) {
			throw new \Exception(__('Package module.json alias does not match the installed module.'));
		}
		if ($jsonSlug === '' || $jsonSlug !== (string) $state['slug']) {
			throw new \Exception(__('Package marketplace slug does not match the installed module.'));
		}

		$manifestVersion = trim((string) ($json['version'] ?? ''));
		$published = trim((string) $state['publishedVersion']);
		$installed = trim((string) $state['installedVersion']);
		if ($manifestVersion === '' || $manifestVersion !== $published) {
			throw new \Exception(__('The downloaded package version (:got) does not match the published version (:expected).', [
				'got'      => $manifestVersion !== '' ? $manifestVersion : '—',
				'expected' => $published !== '' ? $published : '—',
			]));
		}
		if (! $this->isComparableVersion($manifestVersion) || ! $this->isComparableVersion($installed)) {
			throw new \Exception(__('The installed or published version is not a comparable version number.'));
		}
		if (! version_compare($manifestVersion, $installed, '>')) {
			throw new \Exception(__('The published package is not newer than the installed version. Downgrades are not allowed.'));
		}

		$state['json']        = $json;
		$state['rawJson']     = $inspected['rawJson'];
		$state['entries']     = $inspected['entries'];
		$state['entryCount']  = $inspected['entryCount'];
		$state['lastMessage'] = __('Package verified: :name :version (:count files).', [
			'name'    => $expectedName,
			'version' => $manifestVersion,
			'count'   => $inspected['entryCount'],
		]);

		return $state;
	}

	/**
	 * Stage 5: copy the installed module outside Modules/ before replacement.
	 */
	private function stageUpdateBackup(array $state): array
	{
		$name = (string) $state['moduleName'];
		$source = $this->installedModulePath($name);
		if (! File::isDirectory($source) || ! File::exists($source.'/module.json')) {
			throw new \Exception(__('The installed module directory is missing.'));
		}

		$dir = storage_path('app/module-backups');
		if (! File::isDirectory($dir)) {
			File::makeDirectory($dir, 0755, true);
		}

		$backupPath = $dir.'/'.$name.'-'.$state['token'];
		if (File::isDirectory($backupPath)) {
			File::deleteDirectory($backupPath);
		}
		File::copyDirectory($source, $backupPath);
		if (! File::exists($backupPath.'/module.json')) {
			File::deleteDirectory($backupPath);
			throw new \Exception(__('Could not back up the installed module.'));
		}

		$state['backupPath']  = $backupPath;
		$state['backedUp']    = true;
		$state['lastMessage'] = __('Existing module files were backed up.');

		return $state;
	}

	/**
	 * Stage 6: extract to staging, swap into Modules/, restore prefs and uploads.
	 */
	private function stageUpdateReplace(array $state): array
	{
		$name = (string) $state['moduleName'];
		$modulePath = $this->installedModulePath($name);
		$extractPath = storage_path('app/modules/'.$state['token'].'-extract');
		$state['extractPath'] = $extractPath;

		if (File::isDirectory($extractPath)) {
			File::deleteDirectory($extractPath);
		}
		File::makeDirectory($extractPath, 0755, true);

		$zip = new ZipArchive;
		if ($zip->open($state['zipPath']) !== true) {
			throw new \Exception(__('Unable to open the module zip file.'));
		}
		$extracted = $zip->extractTo($extractPath);
		$zip->close();

		$stagedModule = $extractPath.'/'.$name;
		if (! $extracted || ! File::exists($stagedModule.'/module.json')) {
			File::deleteDirectory($extractPath);
			throw new \Exception(__('Could not extract the module package.'));
		}

		$state['replacing'] = true;
		$this->stateSave($state);

		if (File::isDirectory($modulePath) && ! File::deleteDirectory($modulePath)) {
			throw new \Exception(__('Could not replace the installed module files.'));
		}
		if (! File::copyDirectory($stagedModule, $modulePath) || ! File::exists($modulePath.'/module.json')) {
			$this->restoreModuleFromBackup($state);
			File::deleteDirectory($extractPath);
			throw new \Exception(__('Could not replace the installed module files.'));
		}

		$state['filesReplaced'] = true;
		$this->stateSave($state);
		$this->restorePreservedModuleData($state['backupPath'], $modulePath);
		$this->writeModuleJsonValue($modulePath, 'auto_update', (bool) $state['autoUpdate']);
		File::deleteDirectory($extractPath);
		$state['extractPath'] = '';

		$state['lastMessage'] = __('Module files were replaced with published version :version.', [
			'version' => $state['publishedVersion'],
		]);

		return $state;
	}

	/**
	 * Stage 7: pending migrations only; restore previous enabled/disabled status.
	 */
	private function stageUpdateRegister(array $state): array
	{
		$name = (string) $state['moduleName'];
		if (! Module::find($name)) {
			throw new \Exception(__('The updated module could not be registered.'));
		}

		$exit = Artisan::call('module:migrate', ['module' => $name]);
		if ($exit !== 0) {
			$output = Str::limit(Artisan::output(), 400);
			throw new \Exception(__('Migration failed: :out', ['out' => $output]));
		}
		$state['migrated'] = true;
		$this->stateSave($state);

		if (! empty($state['previousEnabled'])) {
			Module::enable($name);
		} else {
			Module::disable($name);
		}

		// New notification events of this version. Existing ones keep their edited texts.
		try {
			NotificationInstaller::addEvents($name);
		} catch (\Throwable $e) {
			Log::error('Notification events of an updated module could not be added', ['module' => $name, 'error' => $e->getMessage()]);
		}

		$state['lastMessage'] = __('Pending migrations ran. Previous module status was restored.');

		return $state;
	}

	/**
	 * Stage 8: caches, verify new version, forget version cache, cleanup.
	 */
	private function stageUpdateFinalize(array $state): array
	{
		$state = $this->stageRefreshCache($state);

		$name = (string) $state['moduleName'];
		$modulePath = $this->installedModulePath($name);
		$fromFile = json_decode((string) File::get($modulePath.'/module.json'), true);
		$installed = is_array($fromFile) ? trim((string) ($fromFile['version'] ?? '')) : '';
		$published = trim((string) $state['publishedVersion']);
		if (! File::exists($modulePath.'/module.json') || $installed === '' || $installed !== $published) {
			throw new \Exception(__('The installed module version could not be verified after the update.'));
		}

		$this->forgetMarketplaceVersionCache();

		$updated = Module::find($name);
		$status = ($updated && $updated->isEnabled()) ? 'active' : 'disabled';
		MarketplaceLifecycleReporter::report('updated', $updated, $status);

		$state['lastMessage'] = __('Module updated successfully to version :version.', [
			'version' => $published,
		]);

		return $state;
	}

	private function installedModulePath(string $name): string
	{
		return base_path('Modules/'.$name);
	}

	private function updateLockPath(string $moduleName): string
	{
		return storage_path('app/modules/locks/'.preg_replace('/[^A-Za-z0-9_\-]/', '_', $moduleName).'.json');
	}

	private function acquireUpdateLock(string $moduleName, string $token): void
	{
		$dir = storage_path('app/modules/locks');
		if (! File::isDirectory($dir)) {
			File::makeDirectory($dir, 0755, true);
		}

		$path = $this->updateLockPath($moduleName);
		if (File::isFile($path)) {
			$lock = json_decode((string) File::get($path), true);
			$owner = is_array($lock) ? (string) ($lock['token'] ?? '') : '';
			$created = is_array($lock) ? (int) ($lock['createdAt'] ?? 0) : 0;
			if ($owner !== '' && $owner !== $token && (time() - $created) < 900) {
				throw new \Exception(__('An update is already in progress for this module.'));
			}
		}

		File::put($path, json_encode([
			'token'     => $token,
			'createdAt' => time(),
		]));
	}

	private function assertUpdateLock(array $state): void
	{
		$name = (string) ($state['moduleName'] ?? '');
		$token = (string) ($state['token'] ?? '');
		if ($name === '' || $token === '') {
			throw new \Exception(__('Update session expired. Please start again.'));
		}
		$path = $this->updateLockPath($name);
		$lock = File::isFile($path) ? json_decode((string) File::get($path), true) : null;
		if (! is_array($lock) || (string) ($lock['token'] ?? '') !== $token) {
			throw new \Exception(__('An update is already in progress for this module.'));
		}
		File::put($path, json_encode([
			'token'     => $token,
			'createdAt' => time(),
		]));
	}

	private function releaseUpdateLock(?array $state): void
	{
		$name = (string) ($state['moduleName'] ?? '');
		$token = (string) ($state['token'] ?? '');
		if ($name === '') {
			return;
		}
		$path = $this->updateLockPath($name);
		if (! File::isFile($path)) {
			return;
		}
		$lock = json_decode((string) File::get($path), true);
		if (! is_array($lock) || (string) ($lock['token'] ?? '') === $token || $token === '') {
			@unlink($path);
		}
	}

	/**
	 * @return list<string>
	 */
	private function preservedModuleRelativeDirs(): array
	{
		return ['Storage', 'storage', 'Uploads', 'uploads'];
	}

	private function restorePreservedModuleData(string $backupPath, string $modulePath): void
	{
		if ($backupPath === '' || ! File::isDirectory($backupPath)) {
			return;
		}
		foreach ($this->preservedModuleRelativeDirs() as $relative) {
			$from = $backupPath.'/'.$relative;
			if (File::isDirectory($from)) {
				File::copyDirectory($from, $modulePath.'/'.$relative);
			}
		}
	}

	private function writeModuleJsonValue(string $modulePath, string $key, $value): void
	{
		$file = $modulePath.'/module.json';
		$json = json_decode((string) File::get($file), true);
		if (! is_array($json)) {
			throw new \Exception(__('The updated module.json could not be read.'));
		}
		$json[$key] = $value;
		$encoded = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		if ($encoded === false || File::put($file, $encoded) === false) {
			throw new \Exception(__('Could not preserve the auto-update preference.'));
		}
	}

	private function restoreModuleFromBackup(array $state): bool
	{
		$backupPath = (string) ($state['backupPath'] ?? '');
		$name = (string) ($state['moduleName'] ?? '');
		if ($backupPath === '' || $name === '' || ! File::isDirectory($backupPath) || ! File::exists($backupPath.'/module.json')) {
			return false;
		}

		$modulePath = $this->installedModulePath($name);
		if (File::isDirectory($modulePath)) {
			File::deleteDirectory($modulePath);
		}
		if (! File::copyDirectory($backupPath, $modulePath) || ! File::exists($modulePath.'/module.json')) {
			return false;
		}

		if (isset($state['previousEnabled'])) {
			if (! empty($state['previousEnabled'])) {
				Module::enable($name);
			} else {
				Module::disable($name);
			}
		}

		return true;
	}

	/**
	 * Restore files when possible. Keep the backup if recovery is incomplete.
	 * Never claims database migrations were reversed.
	 */
	private function rollbackUpdate(?array $state): string
	{
		if (! is_array($state) || ($state['mode'] ?? '') !== 'update') {
			if (is_array($state)) {
				$this->stateForget($state, $state['token'] ?? '', true);
			}

			return '';
		}

		$notes = [];
		$keepBackup = ! empty($state['migrated']);
		$touched = ! empty($state['filesReplaced']) || ! empty($state['backedUp']) || ! empty($state['replacing']);

		if ($touched) {
			$restored = $this->restoreModuleFromBackup($state);
			if ($restored) {
				$notes[] = __('Previous module files were restored.');
			} else {
				$keepBackup = true;
				$backupPath = (string) ($state['backupPath'] ?? '');
				$notes[] = $backupPath !== ''
					? __('The previous module files could not be fully restored. A backup was kept at :path.', ['path' => $backupPath])
					: __('The previous module files could not be fully restored.');
			}
		}

		if (! empty($state['migrated'])) {
			$notes[] = __('Database migrations that already ran cannot be fully reversed.');
		}

		if (! empty($state['extractPath']) && File::isDirectory($state['extractPath'])) {
			File::deleteDirectory($state['extractPath']);
		}

		if (! $keepBackup && ! empty($state['backupPath']) && File::isDirectory($state['backupPath'])) {
			File::deleteDirectory($state['backupPath']);
		}

		$this->releaseUpdateLock($state);
		$this->stateForget($state, $state['token'] ?? '', true);

		return implode(' ', $notes);
	}

	private function stateRead(string $token): ?array
	{
		if (! preg_match('/^[A-Za-z0-9\-]{8,64}$/', $token)) {
			return null;
		}
		$path = $this->statePath($token);
		$state = File::isFile($path) ? json_decode((string) File::get($path), true) : null;

		return is_array($state) ? $state : null;
	}

	private function mergeUpdateStateForRollback(?array $state, string $token): ?array
	{
		$latest = $state;
		if ($token !== '') {
			$disk = $this->stateRead($token);
			if (is_array($disk)) {
				$latest = $disk;
			}
		}
		if (! is_array($state) || ! is_array($latest)) {
			return $latest;
		}
		foreach (['filesReplaced', 'backedUp', 'migrated', 'replacing', 'backupPath', 'extractPath', 'previousEnabled', 'moduleName', 'mode', 'token'] as $key) {
			if (! empty($state[$key]) && empty($latest[$key])) {
				$latest[$key] = $state[$key];
			}
		}

		return $latest;
	}

	private function finishUpdateState(array $state, bool $success): void
	{
		if ($success && ! empty($state['backupPath']) && File::isDirectory($state['backupPath'])) {
			File::deleteDirectory($state['backupPath']);
		}
		if (! empty($state['extractPath']) && File::isDirectory($state['extractPath'])) {
			File::deleteDirectory($state['extractPath']);
		}
		$this->releaseUpdateLock($state);
		$this->stateForget($state, $state['token'] ?? '', true);
	}

	/**
	 * Requirement violations for a parsed module.json (empty array = ok).
	 */
	private function requirementErrors(array $json): array
	{
		$errors = [];

		$requiresPhp = trim((string) ($json['requires_php'] ?? ''));
		if ($requiresPhp !== '' && version_compare(PHP_VERSION, $requiresPhp, '<')) {
			$errors[] = __('This module requires PHP :req or higher. Your server runs PHP :cur.', [
				'req' => $requiresPhp,
				'cur' => PHP_VERSION,
			]);
		}

		$requiresW3cms = trim((string) ($json['required_w3cms_version'] ?? ''));
		$currentW3cms   = (string) config('constants.version');
		if ($requiresW3cms !== '' && version_compare($currentW3cms, $requiresW3cms, '<')) {
			$errors[] = __('This module requires W3CMS :req or higher. Your website runs W3CMS :cur.', [
				'req' => $requiresW3cms,
				'cur' => $currentW3cms,
			]);
		}

		return $errors;
	}

	private function humanSize(int $bytes): string
	{
		$units = ['B', 'KB', 'MB', 'GB'];
		$i     = 0;
		$n     = (float) $bytes;
		while ($n >= 1024 && $i < 3) {
			$n /= 1024;
			$i++;
		}
		return round($n, $i ? 1 : 0) . ' ' . $units[$i];
	}

	/**
	 * ZIP local-header magic check ("PK").
	 * @throws \Exception
	 */
	private function assertZipMagic(string $path, bool $unlinkOnFail = false): void
	{
		if (!is_file($path) || (string) file_get_contents($path, false, null, 0, 2) !== 'PK') {
			if ($unlinkOnFail) {
				@unlink($path);
			}
			throw new \Exception(__('The file is not a valid ZIP package.'));
		}
	}

	/**
	 * Read the root module.json out of an open module zip.
	 * Returns null when the entry is missing.
	 */
	private function zipModuleJson(ZipArchive $zip, string $moduleName): ?string
	{
		$want = $moduleName . '/module.json';
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
			if ($entry === $want) {
				return $zip->getFromIndex($i);
			}
		}
		return null;
	}

	/**
	 * Enforce module.json requirements before extraction (store + upload installs).
	 * Missing file / invalid JSON / unmet requires_php / required_w3cms_version
	 * abort the install; fields that are absent impose no requirement.
	 * @throws \Exception
	 */
	private function validateModuleRequirements(ZipArchive $zip, string $moduleName, string $zipPath): void
	{
		$abort = function (string $message) use ($zip, $zipPath) {
			$zip->close();
			@unlink($zipPath);
			throw new \Exception($message);
		};

		$rawJson = $this->zipModuleJson($zip, $moduleName);
		if ($rawJson === null) {
			$abort(__('Invalid module package: module.json not found.'));
		}

		$json = json_decode((string) $rawJson, true);
		if (!is_array($json)) {
			$abort(__('Invalid module package: invalid module.json.'));
		}

		$errors = $this->requirementErrors($json);
		if ($errors) {
			$abort($errors[0]);
		}
	}

	/**
	 * Fetch module list from remote API (same shape as themes API).
	 * Accepts an array of query params (search_apps, keyword, filter) or a search string.
	 */
	private function getApiModules($query = [])
	{
		$this->apiError = null;

		if (!is_array($query)) {
			$query = ['search_apps' => $query];
		}

		$query = array_filter($query, function ($value) {
			return $value !== null && trim((string) $value) !== '';
		});

		try {
			$response = Http::withHeaders([
				'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.11; rv:41.0) Gecko/20100101 Firefox/41.0',
			])->get(config('constants.modules_api'), $query);

			if ($response->failed()) {
				throw new \Exception('HTTP ' . $response->status());
			}

			$modules = optional($response->object())->modules;
			if (!is_array($modules)) {
				throw new \Exception('Invalid response payload.');
			}
		} catch (\Throwable $e) {
			$this->apiError = $e->getMessage();
			Log::warning('Modules API request failed.', ['query' => $query, 'error' => $e->getMessage()]);
			$modules = null;
		}

		return $this->checkInstalledModules($modules);
	}

	/**
	 * Local refinement until the store API honours keyword/filter params.
	 * keyword: all|name|author|tag (author is API-unsupported -> local LIKE)
	 * filter: featured|popular|recommended|newest|updated
	 */
	private function refineApiModules($modules, $search = '', $keyword = null, $filter = null)
	{
		if (!is_array($modules) || empty($modules)) {
			return $modules;
		}

		$search = trim((string) $search);

		if ($search !== '' && in_array($keyword, ['name', 'author', 'tag'], true)) {
			$needle = mb_strtolower($search);
			$modules = array_values(array_filter($modules, function ($module) use ($needle, $keyword) {
				if ($keyword === 'author') {
					$author   = $module->author ?? null;
					$author   = is_object($author) ? ($author->name ?? '') : (string) $author;
					$haystack = $author . ' ' . ($module->author_email ?? '');
				} elseif ($keyword === 'tag') {
					$haystack = implode(' ', (array) ($module->tags ?? []));
				} else {
					$haystack = (string) ($module->title ?? '');
				}

				return str_contains(mb_strtolower($haystack), $needle);
			}));
		}

		if ($filter === 'newest' || $filter === 'updated') {
			$key = $filter === 'newest' ? 'launching_date' : 'updated_at';
			usort($modules, function ($a, $b) use ($key) {
				return (strtotime((string) ($b->$key ?? '')) ?: 0) <=> (strtotime((string) ($a->$key ?? '')) ?: 0);
			});
		} elseif ($filter === 'popular') {
			// Sorted by the store's download counter (exposed as "downloads" in api_modules).
			usort($modules, function ($a, $b) {
				return ((int) ($b->downloads ?? 0)) <=> ((int) ($a->downloads ?? 0));
			});
		} elseif (in_array($filter, ['featured', 'recommended'], true)) {
			// Modules without tags pass through (they stay visible in every tag chip).
			$matched = array_values(array_filter($modules, function ($module) use ($filter) {
				$tags = array_values(array_filter(array_map('trim', (array) ($module->tags ?? []))));

				return empty($tags) || in_array($filter, $tags, true);
			}));

			// No module is curated for this chip yet -> keep the full list instead of an empty grid.
			$modules = empty($matched) ? $modules : $matched;
		}

		return $modules;
	}

	/**
	 * Fetch one module's full detail from the remote app_detail API.
	 * Returns enriched module array, or null + sets $this->apiError.
	 */
	private function fetchAppDetail(string $slug)
	{
		$this->apiError = null;

		try {
			$url = preg_replace('/\/modules$/', '/app_detail', config('constants.modules_api'));

			$response = Http::timeout(12)->withHeaders([
				'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.11; rv:41.0) Gecko/20100101 Firefox/41.0',
			])->get($url, ['slug' => $slug, 'type' => 'P']);

			if ($response->failed()) {
				throw new \Exception('HTTP ' . $response->status());
			}

			$data = $response->json();
			if (!is_array($data) || empty($data['success']) || empty($data['module']) || ! is_array($data['module'])) {
				throw new \Exception($data['message'] ?? 'Invalid response payload.');
			}

			return $this->enrichMarketplaceModule($data['module'], $slug);
		} catch (\Throwable $e) {
			$this->apiError = $e->getMessage();
			Log::warning('Modules app_detail API request failed.', ['slug' => $slug, 'error' => $e->getMessage()]);
			return null;
		}
	}

	/**
	 * @param  array<string, mixed>  $module
	 * @return array<string, mixed>
	 */
	private function enrichMarketplaceModule(array $module, string $requestSlug): array
	{
		$marketplaceSlug = trim((string) ($module['slug'] ?? $requestSlug));
		$local = $marketplaceSlug !== '' ? $this->resolveByMarketplaceSlug($marketplaceSlug) : null;
		$published = $this->marketplacePublishedVersion($module);
		$module['installed'] = (bool) $local;
		$module['installed_name'] = $local ? $local->getName() : '';
		$module['installed_version'] = $local ? trim((string) $local->get('version')) : '';
		$module['published_version'] = $published;
		$module['update_available'] = $local && $marketplaceSlug !== ''
			&& $this->updateState($local, [$marketplaceSlug => $published]) === 'available';
		$module['updated_at_human'] = ! empty($module['updated_at'])
			? \Illuminate\Support\Carbon::parse($module['updated_at'])->diffForHumans()
			: '';

		if (! empty($module['dependencies']) && is_array($module['dependencies'])) {
			foreach ($module['dependencies'] as $i => $dep) {
				if (! is_array($dep)) {
					continue;
				}
				$depSlug = trim((string) ($dep['slug'] ?? ''));
				$module['dependencies'][$i]['installed'] = $depSlug !== '' && (bool) $this->resolveByMarketplaceSlug($depSlug);
			}
		}

		return $module;
	}

	/**
	 * Install-confirm modal content (AJAX-loaded into #AjaxModalBoxXl).
	 */
	public function install_confirm(Request $request)
	{
		$module = $this->fetchAppDetail((string) $request->input('slug'));
		$dependencyErrors = [];
		$dependencyWarnings = [];
		if (is_array($module)) {
			$manifest = [
				'title' => $module['title'] ?? '',
				'slug' => $module['slug'] ?? '',
				'version' => $module['version'] ?? '',
				'parent' => $module['parent_slug'] ?? null,
			];
			if (isset($module['dependencies']) && is_array($module['dependencies'])) {
				$manifest['dependencies'] = $module['dependencies'];
			}
			$report = ModuleDependencies::guard('install', $manifest);
			$dependencyErrors = $report['errors'];
			$dependencyWarnings = $report['warnings'];
		}

		return view('admin.modules.install_confirm', [
			'module'    => $module,
			'api_error' => $this->apiError,
			'dependencyErrors' => $dependencyErrors,
			'dependencyWarnings' => $dependencyWarnings,
		]);
	}

	/**
	 * Module details offcanvas body (AJAX-loaded into #modDetails).
	 */
	public function module_details(Request $request)
	{
		$slug = trim((string) $request->input('slug'));
		[$module, $reviewsPayload] = $this->fetchAppDetailWithReviews($slug);

		return view('admin.modules.module_details', [
			'module'          => $module,
			'api_error'       => $this->apiError,
			'reviews_payload' => is_array($reviewsPayload) ? $reviewsPayload : null,
		]);
	}

	/**
	 * Load storefront detail + approved reviews without waiting on a second sequential round-trip.
	 *
	 * @return array{0: ?array, 1: ?array}
	 */
	private function fetchAppDetailWithReviews(string $slug): array
	{
		$slug = trim($slug);
		if ($slug === '') {
			$this->apiError = 'Missing slug parameter.';

			return [null, null];
		}

		if (MarketplaceEngagementClient::isInternalProvider()) {
			$module = $this->fetchAppDetail($slug);
			$reviews = null;
			if ($module) {
				$marketplaceSlug = trim((string) ($module['slug'] ?? $slug));
				$reviews = MarketplaceEngagementClient::packageReviews($marketplaceSlug !== '' ? $marketplaceSlug : $slug, 1);
			}

			return [$module, is_array($reviews) ? $reviews : null];
		}

		$this->apiError = null;
		$detailUrl = preg_replace('/\/modules$/', '/app_detail', (string) config('constants.modules_api'));
		$reviewsUrl = MarketplaceEngagementClient::apiRoot().'/api/package_reviews';
		$headers = [
			'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.11; rv:41.0) Gecko/20100101 Firefox/41.0',
			'Accept' => 'application/json',
		];

		try {
			$responses = Http::pool(function ($pool) use ($detailUrl, $reviewsUrl, $slug, $headers) {
				$pool->as('detail')->timeout(12)->withHeaders($headers)->get($detailUrl, ['slug' => $slug, 'type' => 'P']);
				$pool->as('reviews')->timeout(12)->withHeaders($headers)->get($reviewsUrl, ['slug' => $slug, 'page' => 1]);
			});

			$detailResponse = $responses['detail'] ?? null;
			if (! $detailResponse || $detailResponse->failed()) {
				throw new \Exception('HTTP '.($detailResponse ? $detailResponse->status() : '0'));
			}

			$data = $detailResponse->json();
			if (! is_array($data) || empty($data['success']) || empty($data['module']) || ! is_array($data['module'])) {
				throw new \Exception(is_array($data) ? ($data['message'] ?? 'Invalid response payload.') : 'Invalid response payload.');
			}

			$module = $this->enrichMarketplaceModule($data['module'], $slug);

			$reviewsPayload = null;
			$reviewsResponse = $responses['reviews'] ?? null;
			if ($reviewsResponse && ! $reviewsResponse->failed()) {
				$reviewsJson = $reviewsResponse->json();
				$reviewsPayload = is_array($reviewsJson) ? $reviewsJson : null;
			}

			return [$module, $reviewsPayload];
		} catch (\Throwable $e) {
			$this->apiError = $e->getMessage();
			Log::warning('Modules app_detail+reviews API request failed.', ['slug' => $slug, 'error' => $e->getMessage()]);

			return [null, null];
		}
	}

	/**
	 * Mark each API module as installed + enabled status.
	 */
	private function checkInstalledModules($modules)
	{
		if (!is_null($modules) && !empty($modules)) {
			$catalog = ModuleDependencies::installedCatalog();
			foreach ($modules as $key => $value) {
				$marketplaceSlug = trim((string) ($value->slug ?? ''));
				$local           = $marketplaceSlug !== '' ? $this->resolveByMarketplaceSlug($marketplaceSlug) : null;
				$published       = $this->marketplacePublishedVersion($value);
				$value->installed = (bool) $local;
				$value->enabled   = $local ? $local->isEnabled() : false;
				$value->installed_name = $local ? $local->getName() : '';
				$value->installed_version = $local ? trim((string) $local->get('version')) : '';
				$value->published_version = $published;
				$value->update_available = $local && $marketplaceSlug !== ''
					&& $this->updateState($local, [$marketplaceSlug => $published]) === 'available';
				$this->annotateStorefrontRequirements($value, $catalog);
				$modules[$key]     = $value;
			}

			return $modules;
		}

		return array();
	}

	/**
	 * Mark required dependencies and whether install or activation is blocked.
	 * Uses the listing payload plus one local catalog. No extra marketplace requests.
	 *
	 * @param  list<array<string, mixed>>  $catalog
	 */
	private function annotateStorefrontRequirements(object $module, array $catalog): void
	{
		$dependencies = [];
		$raw = $module->dependencies ?? [];
		if (is_object($raw)) {
			$raw = (array) $raw;
		}
		if (is_array($raw)) {
			foreach ($raw as $dependency) {
				if (is_object($dependency)) {
					$dependencies[] = (array) $dependency;
				} elseif (is_array($dependency)) {
					$dependencies[] = $dependency;
				}
			}
		}

		$manifest = [
			'title' => (string) ($module->title ?? ''),
			'slug' => (string) ($module->slug ?? ''),
			'version' => (string) ($module->version ?? $module->latest_version ?? ''),
			'parent' => $module->parent_slug ?? null,
			'dependencies' => $dependencies,
		];
		$report = ModuleDependencies::guard('install', $manifest, ['catalog' => $catalog]);
		$module->requirements_blocked = $report['errors'] !== [];
		$module->required_dependencies = ModuleDependencies::requiredListing($dependencies, $catalog);
	}

	/**
	 * Resolve an installed module by exact marketplace slug (module.json "slug").
	 * Returns null when none match or more than one module shares the same slug.
	 */
	private function resolveByMarketplaceSlug(string $marketplaceSlug)
	{
		$marketplaceSlug = trim($marketplaceSlug);
		if ($marketplaceSlug === '') {
			return null;
		}

		$matches = [];
		foreach (Module::all() as $module) {
			if (! $this->isResolvedModule($module)) {
				continue;
			}
			$localSlug = trim((string) $module->get('slug'));
			if ($localSlug === '' || $localSlug !== $marketplaceSlug) {
				continue;
			}
			$matches[] = $module;
		}

		if (count($matches) === 1) {
			return $matches[0];
		}

		if (count($matches) > 1) {
			Log::warning('Ambiguous marketplace slug match for installed module.', [
				'marketplace_slug' => $marketplaceSlug,
				'module_names'     => array_map(function ($module) {
					return $module->getName();
				}, $matches),
			]);
		}

		return null;
	}

	/**
	 * True when the value is a real nwidart module instance, not a status flag.
	 */
	private function isResolvedModule($module): bool
	{
		return is_object($module)
			&& method_exists($module, 'getName')
			&& method_exists($module, 'get');
	}
}
