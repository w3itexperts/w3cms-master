<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class W3appDownload extends AppModel
{
    protected $table = 'w3app_downloads';

    public $timestamps = false;

    protected $fillable = [
        'w3app_id',
        'version_id',
        'user_id',
        'domain',
        'technology_platform',
        'download_type',
        'downloaded_at',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'downloaded_at' => 'datetime',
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
}