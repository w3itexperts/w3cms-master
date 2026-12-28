<?php

declare(strict_types=1);


// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
use Illuminate\Http\Request;
use Modules\AppManager\App\Http\Controllers\Admin\VersionsController;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appSubmissionReview;
use Modules\AppManager\App\Models\W3appVersion;
use Modules\AppManager\App\Support\SubmissionReviewQueue;

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function line(string $label, bool $ok, string $detail = ''): void
{
    echo ($ok ? '[PASS] ' : '[FAIL] ').$label.($detail !== '' ? ' — '.$detail : '').PHP_EOL;
}

$w3app = W3app::query()->with('latestVersion')->whereHas('latestVersion')->first();
if (! $w3app?->latestVersion) {
    echo "[BLOCKED] No W3App with version\n";
    exit(1);
}

$version = $w3app->latestVersion;
$version->update(['release_status' => 3]);
SubmissionReviewQueue::syncIfVersionInReview($version->fresh(), 2);

$count = W3appSubmissionReview::query()
    ->where('w3app_id', $w3app->id)
    ->where('version_id', $version->id)
    ->whereIn('review_status', SubmissionReviewQueue::ACTIVE_REVIEW_STATUSES)
    ->count();

line('queue row on release_status 3', $count === 1);

SubmissionReviewQueue::syncIfVersionInReview($version->fresh(), 3);
$dup = W3appSubmissionReview::query()
    ->where('w3app_id', $w3app->id)
    ->where('version_id', $version->id)
    ->whereIn('review_status', SubmissionReviewQueue::ACTIVE_REVIEW_STATUSES)
    ->count();
line('no duplicate active queue', $dup === 1);

$version->update(['release_status' => 2]);
line('cleanup version draft', true);