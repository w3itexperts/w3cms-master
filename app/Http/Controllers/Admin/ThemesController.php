<?php

namespace App\Http\Controllers\Admin;

use Hexadog\ThemesManager\Facades\ThemesManager;
use Hexadog\ThemesManager\Facades\Theme;
use App\Http\Traits\DzImportTrait;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Support\MarketplaceLifecycleReporter;
use App\Models\Configuration;
use App\Models\Page;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Menu;
use ZipArchive;
use File;
use Str;

class ThemesController extends Controller
{
	use DzImportTrait;
	/**
	 * Get all themes.
	 * Important for get composer
	 * use this to get description -> $themes['hexadog/bodyshape']->get('description');
	 *
	 * @return mixed
	 */
	public function index(Request $request)
	{

		$page_title = __('common.themes');
		
		$themes     = ThemesManager::all()->toArray();
		$themes     = \Arr::where($themes, function ($item) {
						return $item->getVendor() == 'frontend';
					});
		$currentTheme   = \DzHelper::getFrontendThemeName();

		if($request->isMethod('get'))
		{
			if ($request->get('activate')) {

				$themeName = $request->get('activate');
				$config = New Configuration();
				$config->saveConfig('Theme.select_theme', $themeName);
				return redirect()->route('themes.admin.index')->with('success', __('common.theme_activate_success'));
				
			}
		}

		return view('admin.themes.index', compact('themes', 'currentTheme', 'page_title'));
	}

	public function admin_themes(Request $request)
	{

		$page_title = __('common.themes');
		$themes     = ThemesManager::all()->toArray();
		$themes     = \Arr::where($themes, function ($item) {
						return $item->getVendor() == 'admin';
					});
		$currentTheme   = ThemesManager::current() ? ThemesManager::current()->getName() : '';

		if($request->isMethod('get'))
		{
			if ($request->get('activate')) {

				$themeName = $request->get('activate');
				$config = New Configuration();
				$config->saveConfig('Theme.select_admin_theme', $themeName);

				return redirect()->route('themes.admin.admin_themes')->with('success', __('common.theme_activate_success'));
			}
		}

		return view('admin.themes.index', compact('themes', 'currentTheme', 'page_title'));
	}

	public function import_theme(Request $request)
	{
		if($request->isMethod('post'))
		{

			/*
			 * db_file is the demo-data link of an installed frontend theme
			 * (.../themes/frontend/{theme}/{theme}.xml). Only that local file is
			 * ever read: never another path and never a remote URL.
			 */
			$segments = array_values(array_filter(explode('/', (string) parse_url((string) $request->input('db_file'), PHP_URL_PATH))));
			$fileName = (string) array_pop($segments);
			$theme    = (string) array_pop($segments);
			$xmlPath  = base_path('themes/frontend/'.$theme.'/'.$theme.'.xml');

			if (! preg_match('/^[A-Za-z0-9_\-]+$/', $theme) || strcasecmp($fileName, $theme.'.xml') !== 0 || ! is_file($xmlPath)) {
				return redirect()->back()->with('error', __('common.something_went_wrong'));
			}

			$xml = @simplexml_load_file($xmlPath, 'SimpleXMLElement', LIBXML_NONET);
			if ($xml === false) {
				return redirect()->back()->with('error', __('common.something_went_wrong'));
			}
			$user_id = \Auth::user()->id;

			if($request->input('import_type') == 'draft')
			{
				Blog::where('post_type', '=', config('blog.post_type'))->update(['status' => 2]);
				Page::query()->update(['status' => 2]);
				Menu::with('menu_items')->delete();
			}
			else if($request->input('import_type') == 'delete')
			{
				Blog::with('blog_categories', 'blog_tags', 'blog_seos', 'blog_metas')->delete();
				BlogCategory::query()->delete();
				BlogTag::query()->delete();
				Page::with('page_metas', 'page_seos')->delete();
				Menu::with('menu_items')->delete();
			}

			$message = $this->importData($xml, $user_id);
			return redirect()->back()->with('success', $message);
		}
	}

	public function add_theme(Request $request)
	{
		return $this->addThemeScreen($request, 'frontend');
	}

	public function add_admin_theme(Request $request)
	{
		return $this->addThemeScreen($request, 'admin');
	}

	/**
	 * Store listing, store search and ZIP upload for one theme vendor
	 * ("frontend" or "admin").
	 */
	private function addThemeScreen(Request $request, string $vendor)
	{
		$isAdmin      = $vendor === 'admin';
		$view         = $isAdmin ? 'admin.themes.add_admin_theme' : 'admin.themes.add_theme';
		$listRoute    = $isAdmin ? 'themes.admin.admin_themes' : 'themes.admin.index';
		$page_title   = $isAdmin ? __('common.add_admin_theme') : __('common.add_theme');
		$currentTheme = (string) ($isAdmin ? config('Theme.select_admin_theme') : config('Theme.select_theme'));
		$type         = $isAdmin ? 'A' : null;

		if ($request->isMethod('post')) {
			if ($request->hasFile('theme_zip')) {
				$request->validate(['theme_zip' => ['required', 'file', new \App\Rules\SafeUpload('package')]]);

				$zipPath = null;
				try {
					$zipPath = $this->stageThemeUpload($request->file('theme_zip'));
					$name    = $this->installThemeZip($zipPath, $vendor);
				} catch (\Throwable $e) {
					return redirect()->back()->with('error', $e->getMessage());
				} finally {
					if ($zipPath) {
						@unlink($zipPath);
					}
				}

				return redirect()->route($listRoute)->with('success', __('Theme ":name" was installed. Activate it from this list.', ['name' => $name]));
			}

			if ($request->input('search_apps')) {
				$themes = $this->getApiThemes((string) $request->input('search_apps'), $type);

				return view('admin.themes.ajax_theme', compact('themes', 'currentTheme'));
			}
		}

		$themes = $this->getApiThemes(null, $type);

		return view($view, compact('page_title', 'themes', 'currentTheme'));
	}

	/**
	 * Marketplace theme list. Returns an empty list when the store cannot be reached.
	 */
	private function getApiThemes(?string $searchTxt = null, ?string $type = null)
	{
		$url   = (string) config('constants.themes_api');
		$query = array_filter([
			'search_apps' => $searchTxt,
			'type'        => $type,
		], fn ($value) => $value !== null && $value !== '');

		try {
			$response = Http::connectTimeout(8)->timeout(15)
				->withHeaders(['User-Agent' => 'W3CMS-Core-Marketplace/1.0', 'Accept' => 'application/json'])
				->get($url, $query);
			if ($response->failed()) {
				throw new \Exception('HTTP '.$response->status());
			}
			$themes = optional($response->object())->themes;
		} catch (\Throwable $e) {
			Log::warning('Theme store request failed.', ['error' => $e->getMessage()]);
			$themes = null;
		}

		return $this->checkInstalledTheme($themes);
	}

	private function checkInstalledTheme($themes)
	{
		$installedThemes = $this->getAllThemeNames();

		if(!is_null($themes) && !empty($themes))
		{
			foreach ($themes as $key => $value) {
				$value->installed = false;
				if(in_array($value->slug, $installedThemes))
				{
					$value->installed = true;
				}
				$themes[$key] = $value;
			}

			return $themes;
		}

		return array();
	}

	/**
	 * Install a theme from the store. The browser only says which package it
	 * wants; the URL that is downloaded is the one the marketplace itself lists.
	 */
	public function install_theme(Request $request)
	{
		// The theme script (w3cms_custom.js, handleW3appInstallTheme) shows `msg` and stops
		// only when `error` is exactly false, and treats every other reply as success.
		// So a failure carries error=false and a success carries no `error` key.
		$fail = fn (string $message) => response()->json(['success' => false, 'error' => false, 'msg' => $message, 'message' => $message]);

		$posted = trim((string) $request->input('package'));
		$vendor = $request->input('themetype') === 'admin' ? 'admin' : 'frontend';
		if ($posted === '') {
			return $fail(__('Missing theme package.'));
		}

		$zipPath = null;
		try {
			$packageUrl = $this->resolveStoreThemePackage($posted, $vendor);
			$zipPath    = $this->downloadThemePackage($packageUrl);
			$name       = $this->installThemeZip($zipPath, $vendor);
		} catch (\Throwable $e) {
			Log::warning('Theme install failed.', ['error' => $e->getMessage()]);

			return $fail($e->getMessage());
		} finally {
			if ($zipPath) {
				@unlink($zipPath);
			}
		}

		$route = $vendor === 'admin' ? 'themes.admin.admin_themes' : 'themes.admin.index';

		return response()->json([
			'success'      => true,
			'active_theme' => route($route, ['activate' => $vendor.'/'.$name]),
		]);
	}

	/**
	 * The package URL must be one the configured marketplace currently lists.
	 */
	private function resolveStoreThemePackage(string $posted, string $vendor): string
	{
		foreach ($this->getApiThemes(null, $vendor === 'admin' ? 'A' : null) as $theme) {
			$package = trim((string) ($theme->package ?? ''));
			if ($package !== '' && hash_equals($package, $posted)) {
				return $package;
			}
		}

		throw new \Exception(__('This theme is not offered by the configured marketplace.'));
	}

	/**
	 * Download a theme package from the configured marketplace host only.
	 */
	private function downloadThemePackage(string $packageUrl): string
	{
		$api       = (string) config('constants.themes_api');
		$apiHost   = strtolower((string) parse_url($api, PHP_URL_HOST));
		$apiScheme = strtolower((string) parse_url($api, PHP_URL_SCHEME));
		$apiPort   = parse_url($api, PHP_URL_PORT);
		$host      = strtolower((string) parse_url($packageUrl, PHP_URL_HOST));
		$scheme    = strtolower((string) parse_url($packageUrl, PHP_URL_SCHEME));
		$port      = parse_url($packageUrl, PHP_URL_PORT);

		$schemeOk = $scheme === 'https' || ($scheme === 'http' && $apiScheme === 'http');
		if ($host === '' || $host !== $apiHost || $port !== $apiPort || ! $schemeOk) {
			throw new \Exception(__('Invalid package source: downloads are only allowed from :host.', ['host' => $apiHost]));
		}

		$dir = storage_path('app/themes');
		if (! File::isDirectory($dir)) {
			File::makeDirectory($dir, 0755, true);
		}
		$zipPath = $dir.'/'.Str::uuid().'.zip';

		try {
			$response = Http::connectTimeout(10)->timeout(60)
				->withOptions(['allow_redirects' => false])
				->withHeaders(MarketplaceLifecycleReporter::packageDownloadHeaders('install'))
				->sink($zipPath)->get($packageUrl);
		} catch (\Throwable $e) {
			@unlink($zipPath);
			throw new \Exception(__('Could not download the package: :err', ['err' => $e->getMessage()]));
		}
		if (! $response->successful()) {
			@unlink($zipPath);
			throw new \Exception(__('Package download failed (HTTP :code).', ['code' => $response->status()]));
		}
		if (! is_file($zipPath) || filesize($zipPath) === 0) {
			@unlink($zipPath);
			throw new \Exception(__('The downloaded package is empty.'));
		}
		if (filesize($zipPath) > 204800 * 1024) {
			@unlink($zipPath);
			throw new \Exception(__('The package exceeds the maximum allowed size.'));
		}

		return $zipPath;
	}

	/**
	 * Move an uploaded ZIP out of the request into the staging folder.
	 */
	private function stageThemeUpload($file): string
	{
		$dir = storage_path('app/themes');
		if (! File::isDirectory($dir)) {
			File::makeDirectory($dir, 0755, true);
		}
		$name = Str::uuid().'.zip';
		$file->move($dir, $name);

		return $dir.'/'.$name;
	}

	/**
	 * Check a theme ZIP without extracting it. Returns the theme folder name.
	 */
	private function inspectThemeZip(string $zipPath): string
	{
		/* the checks live in App\Support\ZipInspector, shared with module and language packages */
		$result = \App\Support\ZipInspector::inspect($zipPath, [
			'label'    => 'theme package',
			'required' => 'composer.json',
		]);

		return $result['folder'];
	}

	/**
	 * Inspect, extract to staging, validate the manifest, then move into themes/{vendor}/.
	 * Returns the installed folder name.
	 */
	private function installThemeZip(string $zipPath, string $vendor): string
	{
		$folder = $this->inspectThemeZip($zipPath);
		$target = base_path('themes/'.$vendor.'/'.$folder);
		if (File::exists($target)) {
			throw new \Exception(__('A theme named ":name" is already installed.', ['name' => $folder]));
		}

		$stage = storage_path('app/themes/'.Str::uuid().'-extract');
		File::makeDirectory($stage, 0755, true);

		try {
			$zip = new ZipArchive;
			if ($zip->open($zipPath) !== true || ! $zip->extractTo($stage)) {
				throw new \Exception(__('Could not extract the theme package.'));
			}
			$zip->close();

			$staged   = $stage.'/'.$folder;
			$manifest = is_file($staged.'/composer.json') ? json_decode((string) file_get_contents($staged.'/composer.json'), true) : null;
			if (! is_dir($staged) || ! is_array($manifest) || ($manifest['type'] ?? '') !== 'laravel-theme') {
				throw new \Exception(__('Invalid theme package: composer.json must declare type "laravel-theme".'));
			}
			if (strcasecmp((string) ($manifest['name'] ?? ''), $vendor.'/'.$folder) !== 0) {
				throw new \Exception(__('Invalid theme package: composer.json name must be ":expected".', ['expected' => $vendor.'/'.strtolower($folder)]));
			}
			foreach (File::allFiles($staged, true) as $file) {
				if ($file->isLink()) {
					throw new \Exception(__('Invalid theme package: symbolic links are not allowed.'));
				}
			}

			if (! File::moveDirectory($staged, $target)) {
				if (! File::copyDirectory($staged, $target)) {
					File::deleteDirectory($target);
					throw new \Exception(__('Could not move the theme into place.'));
				}
			}
		} finally {
			File::deleteDirectory($stage);
		}

		return $folder;
	}

	private function getAllThemeNames()
	{
		$themes = ThemesManager::all()->toArray();
		$themeNames = array();
		foreach ($themes as $value) {
			$themeNames[] = $value->getName();
		}

		return $themeNames;
	}

	/**
	 * Delete an installed theme. POST only; the active theme cannot be deleted.
	 */
	public function delete(Request $request)
	{
		$name   = trim((string) $request->input('theme'));
		$vendor = $request->input('vendor') === 'admin' ? 'admin' : 'frontend';

		$found = null;
		foreach (ThemesManager::all() as $theme) {
			if ($theme->getVendor() === $vendor && $theme->getName() === $name) {
				$found = $theme;
				break;
			}
		}
		if ($name === '' || ! $found) {
			return redirect()->back()->with('error', __('Theme not found.'));
		}

		$active     = $vendor === 'admin'
			? (ThemesManager::current() ? ThemesManager::current()->getName() : '')
			: (string) \DzHelper::getFrontendThemeName();
		$configured = (string) config($vendor === 'admin' ? 'Theme.select_admin_theme' : 'Theme.select_theme');
		if (strcasecmp($active, $name) === 0 || strcasecmp($configured, $vendor.'/'.$name) === 0 || strcasecmp($configured, $name) === 0) {
			return redirect()->back()->with('error', __('The active theme cannot be deleted. Activate another theme first.'));
		}

		$root = realpath(base_path('themes/'.$vendor));
		$path = realpath(base_path('themes/'.$vendor.'/'.$name));
		if (! $root || ! $path || ! str_starts_with($path, $root.DIRECTORY_SEPARATOR) || ! is_dir($path)) {
			return redirect()->back()->with('error', __('Theme not found.'));
		}

		if (File::deleteDirectory($path)) {
			return redirect()->back()->with('success', __('Theme deleted successfully.'));
		}

		return redirect()->back()->with('error', __('Something went wrong with deleting theme.'));
	}
}
