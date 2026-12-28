<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Country;
use Illuminate\Http\Request;
use Google\Cloud\Translate\V2\TranslateClient;
use Illuminate\Support\Facades\Http;
use ZipArchive;
use Illuminate\Support\Facades\File;

class LanguageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if($request->isMethod('post'))
        {
            $language = (string) $request->input('language_hidden');
            $file = (string) $request->input('file_name_hidden');

            /* only an installed language folder and a file name that exists in the English pack can be written */
            if (!$this->isLanguageCode($language) || !is_dir(lang_path($language)) || !$this->isLanguageFile($file)) {
                abort(422, __('common.something_went_wrong'));
            }

            $translations = [];
            foreach ((array) $request->input('language', []) as $key => $value) {
                if (is_array($value)) {
                    foreach ($value as $subKey => $subValue) {
                        if (is_scalar($subValue) || $subValue === null) {
                            $translations[(string) $key][(string) $subKey] = (string) $subValue;
                        }
                    }
                } elseif (is_scalar($value) || $value === null) {
                    $translations[(string) $key] = (string) $value;
                }
            }

            /* var_export escapes keys and values, so request text can never become PHP code */
            $contents = "<?php \n\nreturn ".var_export($translations, true).";\n";

            $filePath = lang_path($language.'/'.$file.'.php');
            return file_put_contents($filePath, $contents, LOCK_EX);

        }
        $page_title = __('common.languages');

        $allinstalledlanguage = $this->getLanguages();
        $allfiles = $this->getLanguageFiles('en');
        $alllanguages = config('lang.default');
        $languages =  array_diff_key($alllanguages,$allinstalledlanguage);
        $langKeysArray = array_keys($languages);
        $installed_language = array_intersect_key($alllanguages,$allinstalledlanguage);
        return view('admin.languages.index', compact('page_title', 'languages','allfiles','installed_language','alllanguages','langKeysArray'));

    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $translations   = Null;
        if($request->isMethod('post'))
        {
            $language       = $request->input('language');
            $file_name           = $request->input('file_name');
            $translations   = $this->getTranslations($language, $file_name);
        }
        return view('admin.languages.show', compact('translations'));

    }

    public function translate(Request $request)
    {
        $apiKey = env('GOOGLE_TRANSLATION_API_KEY');
        $text = $request->input('text');
        $targetLanguage = $request->input('lang_type');

        $translate = new TranslateClient([
            'key' => $apiKey
        ]);

        $translation = $translate->translate($text, [
            'target' => $targetLanguage
        ]);

        return response()->json([
            'original' => $text,
            'translation' => $translation['text']
        ]);
    }

    public function add_language(Request $request)
    {
        if($request->input('new_language')==''){
            return redirect()->back();
        }
        $language = (string) $request->input('new_language');
        if (!$this->isLanguageCode($language)) {
            return redirect()->back()->with('error', __('common.something_went_wrong'));
        }

        $zipPath = null;

        try {
            $url = (string) config('constants.language_api');
            $response = Http::timeout(15)->get($url, ['filename' => $language]);
            $lang_file = (string) (optional($response->object())->language_file ?? '');

            /* the package must come from the same https host as the language API */
            $api = parse_url($url);
            $pkg = parse_url($lang_file);
            if (($pkg['scheme'] ?? '') !== 'https' || empty($pkg['host']) || strcasecmp($pkg['host'], (string) ($api['host'] ?? '')) !== 0) {
                throw new \Exception(__('The language package is not available.'));
            }

            $dir = storage_path('app/lang-packs');
            if (!File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $zipPath = $dir.'/'.\Illuminate\Support\Str::uuid().'.zip';

            $download = Http::timeout(60)->withOptions(['allow_redirects' => false, 'sink' => $zipPath])->get($lang_file);
            if (!$download->successful() || !is_file($zipPath) || filesize($zipPath) > 20 * 1024 * 1024) {
                throw new \Exception(__('The language package could not be downloaded.'));
            }

            /* same inspector as theme and module packages: one folder, named after the language, translation files only */
            $checked = \App\Support\ZipInspector::inspect($zipPath, [
                'label'       => 'language package',
                'max_entries' => 500,
                'max_bytes'   => 20 * 1024 * 1024,
                'extensions'  => ['php', 'json'],
            ]);
            if (strcasecmp($checked['folder'], $language) !== 0) {
                throw new \Exception(__('The language package does not match the selected language.'));
            }

            $zip = new ZipArchive;
            if ($zip->open($zipPath) !== true || !$zip->extractTo(lang_path())) {
                throw new \Exception(__('The language package could not be extracted.'));
            }
            $zip->close();

            return redirect()->back()->with(['language' => $language, 'success' => __('Language Added successfully.')]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage() ?: __('common.something_went_wrong'));
        } finally {
            if ($zipPath && is_file($zipPath)) {
                @unlink($zipPath);
            }
        }
    }

    private function isLanguageCode($language): bool
    {
        return is_string($language) && preg_match('/^[A-Za-z]{2,3}([_\-][A-Za-z0-9]{2,8})?$/', $language) === 1;
    }

    private function isLanguageFile($file): bool
    {
        return is_string($file) && preg_match('/^[A-Za-z0-9_\-]{1,60}$/', $file) === 1 && is_file(lang_path('en/'.$file.'.php'));
    }

    private function getLanguages()
    {
        $langBasePath = base_path('lang');
        $files = scandir($langBasePath);

        $languages = [];

        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                $language = pathinfo($file, PATHINFO_FILENAME);
                $languages[$language] = $this->getLanguageFiles($language);
            }
        }
        return $languages;
    }

    private function getTranslations($language, $file)
    {
        if (!$this->isLanguageCode($language) || !$this->isLanguageFile($file)) {
            return [];
        }

        $filePath = lang_path($language.'/'.$file.'.php');
        if (file_exists($filePath)) {
            return require $filePath;
        }

        return [];
    }

    private function getLanguageFiles($language)
    {
        $langBasePath = base_path('lang').'/'.$language;
        $files = scandir($langBasePath);

        $langFiles = [];

        foreach ($files as $file) {
            if ($file !== '.' && $file !== '..') {
                $langFiles[] = pathinfo($file, PATHINFO_FILENAME);
            }
        }

        return $langFiles;

    }


}
