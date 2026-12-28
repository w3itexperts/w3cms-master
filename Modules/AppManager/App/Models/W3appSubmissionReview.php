<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class W3appSubmissionReview extends AppModel
{
    protected $table = 'w3app_submission_reviews';

    protected $fillable = [
        'w3app_id',
        'version_id',
        'reviewer_id',
        'review_status',
        'review_type',
        'review_notes',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'review_status' => 'integer',
            'review_type' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function w3app(): BelongsTo
    {
        return $this->belongsTo(W3app::class, 'w3app_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(W3appVersion::class, 'version_id');
    }

    public function statusLabel(): string
    {
        return config('appmanager.submission_review_status.'.$this->review_status, (string) $this->review_status);
    }

    public function statusBadgeClass(): string
    {
        return config('appmanager.submission_review_status_badges.'.$this->review_status, 'bg-secondary-subtle text-secondary');
    }

    public function reviewTypeLabel(): string
    {
        return config('appmanager.submission_review_type.'.$this->review_type, (string) $this->review_type);
    }
}