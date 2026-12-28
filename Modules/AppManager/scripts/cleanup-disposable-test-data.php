<?php

declare(strict_types=1);


// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
use Modules\AppManager\App\Models\ThemePreset;
use Modules\AppManager\App\Models\W3appCategory;
use Modules\AppManager\App\Support\W3appStorage;

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$deleted = [];

foreach (['Browser Category Icon', 'Browser Icon Category Nov21'] as $title) {
    W3appCategory::query()->where('title', $title)->get()->each(function (W3appCategory $cat) use (&$deleted) {
    if ($cat->icon) {
        W3appStorage::delete($cat->icon);
    }
    $cat->delete();
        $deleted[] = 'category:'.$cat->code;
    });
}

ThemePreset::query()->where('title', 'BROWSER-PRESET-NOV21')->get()->each(function (ThemePreset $preset) use (&$deleted) {
    if ($preset->preview_image) {
        W3appStorage::delete($preset->preview_image);
    }
    $preset->delete();
    $deleted[] = 'preset:'.$preset->title;
});

echo empty($deleted) ? "No disposable records found.\n" : "Removed: ".implode(', ', $deleted)."\n";