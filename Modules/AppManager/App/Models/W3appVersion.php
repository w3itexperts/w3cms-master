<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class W3appVersion extends AppModel
{
    protected $table = 'w3app_versions';

    protected $fillable = [
        'w3app_id',
        'version',
        'release_type',
        'development_status',
        'release_status',
        'minimum_w3cms_version',
        'minimum_php_version',
        'release_notes',
        'package_file',
        'package_size',
        'checksum',
        'released_at',
    ];

    /**
     * A new version is a Draft until someone publishes it. The database column
     * still defaults to 1 (Published); this keeps code-created rows safe.
     */
    protected $attributes = [
        'release_status' => 2,
    ];

    protected function casts(): array
    {
        return [
            'released_at' => 'datetime',
            'release_status' => 'integer',
        ];
    }

    public function w3app(): BelongsTo
    {
        return $this->belongsTo(W3app::class, 'w3app_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(W3appFile::class, 'w3app_version_id');
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(W3appDownload::class, 'version_id');
    }

    public function submissionReviews(): HasMany
    {
        return $this->hasMany(W3appSubmissionReview::class, 'version_id');
    }

    public function installations(): HasMany
    {
        return $this->hasMany(InstalledW3app::class, 'w3app_version_id');
    }

    public function developmentStatusLabel(): string
    {
        return config('appmanager.development_status_labels.'.$this->development_status, $this->development_status);
    }

    public function developmentStatusBadgeClass(): string
    {
        return config('appmanager.development_status_badges.'.$this->development_status, 'bg-secondary-subtle text-secondary');
    }

    public function releaseTypeLabel(): string
    {
        return config('appmanager.release_type.'.$this->release_type, $this->release_type);
    }

    public function releaseTypeBadgeClass(): string
    {
        return config('appmanager.release_type_badges.'.$this->release_type, 'bg-secondary-subtle text-secondary');
    }

    public function releaseStatusLabel(): string
    {
        return config('appmanager.release_status.'.$this->release_status, (string) $this->release_status);
    }

    public function releaseStatusBadgeClass(): string
    {
        return config('appmanager.release_status_badges.'.$this->release_status, 'bg-secondary-subtle text-secondary');
    }
}