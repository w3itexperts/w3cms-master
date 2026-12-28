<?php

declare(strict_types=1);


// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appSubmissionReview;
use Modules\AppManager\App\Support\SubmissionReviewQueue;

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = User::query()->first();
if ($user) {
    Auth::login($user);
}

$w3app = W3app::query()
    ->with(['latestVersion'])
    ->whereHas('latestVersion', fn ($q) => $q->where('release_status', '!=', 3))
    ->orderByDesc('id')
    ->first();

if (! $w3app?->latestVersion) {
    $w3app = W3app::query()->with('latestVersion')->whereHas('latestVersion')->orderByDesc('id')->first();
    if ($w3app?->latestVersion && (int) $w3app->latestVersion->release_status === 3) {
        $w3app->latestVersion->update(['release_status' => 2]);
        $w3app->load('latestVersion');
    }
}

if (! $w3app?->latestVersion) {
    fwrite(STDERR, "No W3App with version\n");
    exit(1);
}

$version = $w3app->latestVersion;
$prev = (int) $version->release_status;
$version->update(['release_status' => 3]);
$submission = SubmissionReviewQueue::syncIfVersionInReview($version->fresh(), $prev);
if (! $submission) {
    $submission = SubmissionReviewQueue::ensureQueueItem($version->fresh());
}

if (! $submission instanceof W3appSubmissionReview) {
    fwrite(STDERR, "Failed to create submission queue item\n");
    exit(1);
}

echo json_encode([
    'w3app_id' => $w3app->id,
    'w3app_code' => $w3app->code,
    'version_id' => $version->id,
    'submission_id' => $submission->id,
    'pending_url' => url('/admin/app-manager/submissions/pending'),
    'view_url' => url('/admin/app-manager/submissions/view/'.$submission->id),
], JSON_PRETTY_PRINT).PHP_EOL;