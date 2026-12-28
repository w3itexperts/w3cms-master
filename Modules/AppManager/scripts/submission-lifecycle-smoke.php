<?php

declare(strict_types=1);


// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Modules\AppManager\App\Http\Controllers\Admin\SubmissionsController;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appSubmissionReview;
use Modules\AppManager\App\Support\SubmissionReviewQueue;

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

$w3app = W3app::query()->with('latestVersion')->whereHas('latestVersion')->first();
if (! $w3app?->latestVersion) {
    echo "[BLOCKED] No W3App with version\n";
    exit(1);
}

$version = $w3app->latestVersion;
$prev = (int) $version->release_status;
$version->update(['release_status' => 3]);
$submission = SubmissionReviewQueue::syncIfVersionInReview($version->fresh(), $prev);
line('queue item created', $submission instanceof W3appSubmissionReview);

$controller = app(SubmissionsController::class);
$approve = new \Illuminate\Http\Request([
    'review_status' => 3,
    'review_type' => 1,
    'review_notes' => 'Approved in lifecycle smoke.',
]);
$controller->update($approve, $submission->id);
$version->refresh();
line('approve -> version release_status 4', (int) $version->release_status === 4);

$version->update(['release_status' => 3]);
$submission2 = SubmissionReviewQueue::syncIfVersionInReview($version->fresh(), 4);
$reject = new \Illuminate\Http\Request([
    'review_status' => 4,
    'review_type' => 1,
    'review_notes' => 'Rejected in lifecycle smoke.',
]);
$controller->update($reject, $submission2->id);
$version->refresh();
line('reject -> version release_status 5', (int) $version->release_status === 5);

$version->update(['release_status' => 3]);
$submission3 = SubmissionReviewQueue::syncIfVersionInReview($version->fresh(), 5);
$changes = new \Illuminate\Http\Request([
    'review_status' => 5,
    'review_type' => 1,
    'review_notes' => 'Changes requested in lifecycle smoke.',
]);
$controller->update($changes, $submission3->id);
$version->refresh();
line('changes -> version release_status 2 (Draft)', (int) $version->release_status === 2);

$dup = SubmissionReviewQueue::syncIfVersionInReview($version->fresh(), 2);
$activeCount = W3appSubmissionReview::query()
    ->where('w3app_id', $w3app->id)
    ->where('version_id', $version->id)
    ->whereIn('review_status', SubmissionReviewQueue::ACTIVE_REVIEW_STATUSES)
    ->count();
line('no duplicate after re-enter review', $activeCount <= 1);

$version->update(['release_status' => 2]);