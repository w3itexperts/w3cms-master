<?php

namespace Modules\AppManager\App\Support;

use Modules\AppManager\App\Models\W3appSubmissionReview;
use Modules\AppManager\App\Models\W3appVersion;

class SubmissionReviewQueue
{
    /** Submission review_status values that keep a version in the active queue. */
    public const ACTIVE_REVIEW_STATUSES = [1, 2];

    /** Terminal submission review_status values (history). */
    public const TERMINAL_REVIEW_STATUSES = [3, 4, 5];

    /**
     * Map submission decision → w3app_versions.release_status (SQL v2).
     */
    public const VERSION_RELEASE_FROM_SUBMISSION = [
        3 => 4, // Approved → Approved
        4 => 5, // Rejected → Rejected
        5 => 2, // Changes Requested → Draft
    ];

    public static function ensureQueueItem(W3appVersion $version): W3appSubmissionReview
    {
        $version->loadMissing('w3app');

        $existing = W3appSubmissionReview::query()
            ->where('w3app_id', $version->w3app_id)
            ->where('version_id', $version->id)
            ->whereIn('review_status', self::ACTIVE_REVIEW_STATUSES)
            ->orderByDesc('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $reviewType = W3appSubmissionReview::query()
            ->where('w3app_id', $version->w3app_id)
            ->exists() ? 2 : 1;

        return W3appSubmissionReview::query()->create([
            'w3app_id' => $version->w3app_id,
            'version_id' => $version->id,
            'review_status' => 1,
            'review_type' => $reviewType,
        ]);
    }

    public static function syncIfVersionInReview(W3appVersion $version, ?int $previousReleaseStatus = null): ?W3appSubmissionReview
    {
        $current = (int) $version->release_status;
        if ($current !== 3) {
            return null;
        }
        if ($previousReleaseStatus !== null && (int) $previousReleaseStatus === 3) {
            return null;
        }

        return self::ensureQueueItem($version);
    }

    public static function syncVersionReleaseFromSubmissionDecision(
        W3appSubmissionReview $submission,
        int $submissionReviewStatus
    ): void {
        if (! isset(self::VERSION_RELEASE_FROM_SUBMISSION[$submissionReviewStatus])) {
            return;
        }

        $version = $submission->version;
        if (! $version) {
            return;
        }

        $target = self::VERSION_RELEASE_FROM_SUBMISSION[$submissionReviewStatus];
        if ((int) $version->release_status === $target) {
            return;
        }

        $version->update(['release_status' => $target]);
    }
}