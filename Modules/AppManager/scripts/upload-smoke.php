<?php

declare(strict_types=1);


// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Modules\AppManager\App\Http\Controllers\Admin\CategoriesController;
use Modules\AppManager\App\Http\Controllers\Admin\ThemePresetsController;
use Modules\AppManager\App\Models\ThemePreset;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appCategory;
use Modules\AppManager\App\Support\W3appStorage;

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function line(string $label, bool $ok, string $detail = ''): void
{
    echo ($ok ? '[PASS] ' : '[FAIL] ').$label.($detail !== '' ? ' — '.$detail : '').PHP_EOL;
}

$user = User::query()->first();
if ($user) {
    Auth::login($user);
}

$pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$makePng = static function () use ($pngBytes): UploadedFile {
    $tmp = sys_get_temp_dir().'/upload-smoke-'.uniqid('', true).'.png';
    file_put_contents($tmp, $pngBytes);

    return new UploadedFile($tmp, 'smoke.png', 'image/png', null, true);
};
$png = $makePng();

$xmlPath = sys_get_temp_dir().'/preset-browser-test.xml';
file_put_contents($xmlPath, '<?xml version="1.0"?><preset><name>BrowserTest</name></preset>');
$xml = new UploadedFile($xmlPath, 'preset-browser-test.xml', 'text/xml', null, true);

$cat = app(CategoriesController::class);
$catReq = \Illuminate\Http\Request::create('/', 'POST', [
    'code' => 'BR-CAT-'.substr(uniqid(), -4),
    'title' => 'Browser Category Icon',
    'slug' => 'browser-category-icon-'.time(),
    'category_scope' => 'M',
    'sort_order' => 99,
    'status' => 'active',
], [], ['icon_file' => $png]);
$catRes = $cat->store($catReq);
line('category icon store', $catRes->getSession()->has('success'));
$storedCat = W3appCategory::query()->where('title', 'Browser Category Icon')->latest('id')->first();
line('category icon persisted', $storedCat && ! empty($storedCat->icon), $storedCat->icon ?? '');

$theme = W3app::query()->whereIn('type', ['T', 'A'])->orderBy('id')->first();
if ($theme) {
    $tp = app(ThemePresetsController::class);
    $png2 = $makePng();
    $xml2 = new UploadedFile($xmlPath, 'preset-browser-test.xml', 'text/xml', null, true);
    $tpReq = \Illuminate\Http\Request::create('/', 'POST', [
        'w3app_id' => $theme->id,
        'title' => 'BROWSER-PRESET-UPLOAD-'.time(),
        'status' => 'active',
        'sort_order' => 2,
    ], [], ['preview_file' => $png2, 'preset_xml_file' => $xml2]);
    $tpRes = $tp->store($tpReq);
    line('preset upload store', $tpRes->getSession()->has('success'));
    $preset = ThemePreset::query()->where('title', 'like', 'BROWSER-PRESET-UPLOAD-%')->latest('id')->first();
    line('preset preview path', $preset && ! empty($preset->preview_image));
    line('preset xml data', $preset && str_contains((string) $preset->preset_data_xml, 'BrowserTest'));
    if ($preset) {
        $preset->delete();
        if ($preset->preview_image) {
            W3appStorage::delete($preset->preview_image);
        }
    }
}

if ($storedCat) {
    if ($storedCat->icon) {
        W3appStorage::delete($storedCat->icon);
    }
    $storedCat->delete();
}

@unlink($xmlPath);