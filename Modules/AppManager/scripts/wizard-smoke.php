<?php

// Manual tool: command line only. Never reachable from the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Modules\AppManager\App\Http\Controllers\Admin\W3appsController;
use Modules\AppManager\App\Models\W3app;
use Modules\AppManager\App\Models\W3appAuthor;
use Modules\AppManager\App\Models\W3appCategory;

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function line($label, $ok, $detail = '')
{
    echo ($ok ? '[OK] ' : '[FAIL] ').$label.($detail !== '' ? ' — '.$detail : '').PHP_EOL;
}

$author = W3appAuthor::query()->firstOrFail();
$category = W3appCategory::query()->where('status', 'active')->first();
if (! $category) {
  $category = W3appCategory::query()->create([
      'code' => 'SMK-CAT',
      'title' => 'Smoke Category',
      'slug' => 'smoke-category',
      'category_scope' => 'ALL',
      'status' => 'active',
  ]);
}

$controller = app(W3appsController::class);
$suffix = strtolower(bin2hex(random_bytes(3)));
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$tmpIcon = tempnam(sys_get_temp_dir(), 'ico');
$tmpCover = tempnam(sys_get_temp_dir(), 'cov');
$tmpZip = tempnam(sys_get_temp_dir(), 'zip').'.zip';
file_put_contents($tmpIcon, $png);
file_put_contents($tmpCover, $png);
$zipArchive = new ZipArchive();
$zipArchive->open($tmpZip, ZipArchive::CREATE);
$zipArchive->addFromString('readme.txt', 'wizard smoke');
$zipArchive->close();

$draftNew = Request::create('/admin/app-manager/w3apps/wizard-draft', 'POST', [
    'resume_step' => 2,
    'type' => 'M',
    'title' => 'Draft Smoke '.$suffix,
    'slug' => 'draft-smoke-'.$suffix,
    'code' => 'DRF-'.$suffix,
    'author_id' => $author->id,
    'excerpt' => 'Draft short',
    'description' => '<p>Draft desc</p>',
    'version' => '0.1.0',
    'release_type' => 'minor',
    'development_status' => 'P',
    'category_ids' => [$category->id],
    'category_primary_id' => $category->id,
], [], [
    'icon' => new UploadedFile($tmpIcon, 'icon.png', 'image/png', null, true),
    'preview_image' => new UploadedFile($tmpCover, 'cover.png', 'image/png', null, true),
]);
$draftNew->headers->set('Accept', 'application/json');
$rDraft = $controller->saveWizardDraft($draftNew);
$dDraft = json_decode($rDraft->getContent(), true);
$draftId = (int) ($dDraft['w3app_id'] ?? 0);
$draftRec = W3app::query()->with(['latestVersion', 'categories'])->find($draftId);
line(
    'wizard draft create multi-step',
    ($dDraft['success'] ?? false)
        && $draftRec
        && $draftRec->status === 'P'
        && $draftRec->technology_platform === 'L'
        && filled($draftRec->icon)
        && $draftRec->latestVersion
        && (int) $draftRec->latestVersion->release_status === 2
        && $draftRec->categories()->count() === 1,
    json_encode($dDraft['errors'] ?? [])
);
if ($draftId > 0) {
    $controller->destroy(Request::create('/'), $draftId);
}

$tmpIcon2 = tempnam(sys_get_temp_dir(), 'ico');
$tmpCover2 = tempnam(sys_get_temp_dir(), 'cov');
$tmpZip2 = tempnam(sys_get_temp_dir(), 'zip').'.zip';
file_put_contents($tmpIcon2, $png);
file_put_contents($tmpCover2, $png);
$zipArchive2 = new ZipArchive();
$zipArchive2->open($tmpZip2, ZipArchive::CREATE);
$zipArchive2->addFromString('readme.txt', 'wizard smoke');
$zipArchive2->close();
$tmpIcon = $tmpIcon2;
$tmpCover = $tmpCover2;
$tmpZip = $tmpZip2;

$step1 = Request::create('/admin/app-manager/w3apps/wizard-step', 'POST', [
    'step' => 1,
    'type' => 'M',
    'title' => 'Wizard Smoke '.$suffix,
    'slug' => 'wizard-smoke-'.$suffix,
    'code' => 'WIZ-'.$suffix,
    'author_id' => $author->id,
    'technology_platform' => 'L',
    'status' => 'P',
    'excerpt' => 'Short',
    'description' => '<p>Desc</p>',
    'is_core' => '0',
    'is_featured' => '0',
]);
$step1->headers->set('Accept', 'application/json');
$r1 = $controller->saveWizardStep($step1);
$d1 = json_decode($r1->getContent(), true);
line('step1 saves', ($d1['success'] ?? false) && ! empty($d1['w3app_id']), json_encode($d1['errors'] ?? []));

$id = (int) ($d1['w3app_id'] ?? 0);

$empty1 = Request::create('/admin/app-manager/w3apps/wizard-step', 'POST', ['step' => 1]);
$empty1->headers->set('Accept', 'application/json');
$rEmpty = $controller->saveWizardStep($empty1);
$dEmpty = json_decode($rEmpty->getContent(), true);
line('step1 rejects empty', $rEmpty->getStatusCode() === 422 && isset($dEmpty['errors']['title']), json_encode($dEmpty['errors'] ?? []));

$step2 = Request::create('/admin/app-manager/w3apps/wizard-step/'.$id, 'POST', [
    'step' => 2,
    'demo_link' => 'https://demo.example.com',
    'documentation_link' => 'https://docs.example.com',
    'minimum_w3cms_version' => '3.0.0',
    'minimum_php_version' => '8.1',
    'release_notes' => 'Initial release',
], [], [
    'icon' => new UploadedFile($tmpIcon, 'icon.png', 'image/png', null, true),
    'preview_image' => new UploadedFile($tmpCover, 'cover.png', 'image/png', null, true),
    'package_file' => new UploadedFile($tmpZip, 'pkg.zip', 'application/zip', null, true),
]);
$step2->headers->set('Accept', 'application/json');
$r2 = $controller->saveWizardStep($step2, $id);
$d2 = json_decode($r2->getContent(), true);
$w2 = W3app::query()->with('latestVersion')->find($id);
$v2 = $w2?->latestVersion;
line('step2 stores media', ($d2['success'] ?? false) && $w2 && $w2->icon && $w2->preview_image && $v2?->package_file, json_encode($d2['errors'] ?? $d2));
line(
    'step2 initial version defaults',
    $v2
        && $v2->version === '1.0.0'
        && $v2->release_type === 'major'
        && $v2->development_status === 'L'
        && $v2->minimum_w3cms_version === '3.0.0'
        && $v2->minimum_php_version === '8.1'
        && $v2->release_notes === 'Initial release'
        && $v2->released_at
        && $v2->released_at->greaterThanOrEqualTo(now()->subMinute()),
    json_encode($v2 ? $v2->only(['version', 'release_type', 'development_status', 'release_status', 'minimum_w3cms_version', 'minimum_php_version', 'release_notes', 'released_at']) : [])
);

$step2Edit = Request::create('/admin/app-manager/w3apps/wizard-step/'.$id, 'POST', [
    'step' => 2,
    'demo_link' => 'https://demo2.example.com',
]);
$step2Edit->headers->set('Accept', 'application/json');
$r2e = $controller->saveWizardStep($step2Edit, $id);
$d2e = json_decode($r2e->getContent(), true);
$w2e = W3app::query()->with('latestVersion')->find($id);
$pkgBefore = $v2?->package_file;
$pkgAfter = $w2e?->latestVersion?->package_file;
line(
    'step2 with package skips new zip',
    ($d2e['success'] ?? false)
        && $w2e
        && $pkgAfter === $pkgBefore
        && $w2e->demo_link === 'https://demo2.example.com',
    json_encode([
        'response' => $d2e,
        'pkg_before' => $pkgBefore,
        'pkg_after' => $pkgAfter,
    ])
);

$step3 = Request::create('/admin/app-manager/w3apps/wizard-step/'.$id, 'POST', [
    'step' => 3,
    'category_ids' => [$category->id],
    'category_primary_id' => $category->id,
]);
$step3->headers->set('Accept', 'application/json');
$r3 = $controller->saveWizardStep($step3, $id);
$d3 = json_decode($r3->getContent(), true);
line('step3 syncs categories', ($d3['success'] ?? false) && $w2 && $w2->categories()->count() === 1);

$step4 = Request::create('/admin/app-manager/w3apps/wizard-step/'.$id, 'POST', ['step' => 4, 'parent_id' => '']);
$step4->headers->set('Accept', 'application/json');
$r4 = $controller->saveWizardStep($step4, $id);
$d4 = json_decode($r4->getContent(), true);
line('step4 saves hierarchy', (bool) ($d4['success'] ?? false));

$step5 = Request::create('/admin/app-manager/w3apps/wizard-step/'.$id, 'POST', ['step' => 5, 'dependencies' => []]);
$step5->headers->set('Accept', 'application/json');
$r5 = $controller->saveWizardStep($step5, $id);
$d5 = json_decode($r5->getContent(), true);
line('step5 saves dependencies', (bool) ($d5['success'] ?? false));

$complete = Request::create('/admin/app-manager/w3apps/wizard-complete/'.$id, 'POST', [
    'step' => 5,
    'is_edit' => '0',
    'type' => 'M',
    'title' => 'Wizard Smoke '.$suffix,
    'code' => 'WIZ-'.$suffix,
    'author_id' => $author->id,
    'technology_platform' => 'L',
    'status' => 'D',
    'excerpt' => 'Short',
    'description' => '<p>Desc</p>',
    'version' => '1.0.0',
    'release_type' => 'major',
    'development_status' => 'D',
    'release_status' => '1',
    'category_ids' => [$category->id],
    'category_primary_id' => $category->id,
]);
$complete->headers->set('Accept', 'application/json');
$r6 = $controller->completeWizard($complete, $id);
$d6 = json_decode($r6->getContent(), true);
$wFinal = W3app::query()->find($id);
line('complete wizard', ($d6['success'] ?? false) && (int) $wFinal?->wizard_completed_step === 5, $d6['redirect_url'] ?? json_encode($d6['errors'] ?? []));

$controller->destroy(Request::create('/'), $id);
line('cleanup', ! W3app::query()->where('id', $id)->exists());

@unlink($tmpIcon);
@unlink($tmpCover);
@unlink($tmpZip);