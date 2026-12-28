<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstalledW3app extends AppModel
{
    protected $table = 'installed_w3apps';

    protected $fillable = [
        'w3app_id',
        'w3app_version_id',
        'domain',
        'status',
        'installed_at',
        'enabled_at',
        'disabled_at',
        'uninstalled_at',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'installed_at' => 'datetime',
            'enabled_at' => 'datetime',
            'disabled_at' => 'datetime',
            'uninstalled_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    public function statusLabel(): string
    {
        $status = (string) $this->status;

        return (string) config('appmanager.installation_status.'.$status, $status !== '' ? $status : '—');
    }

    public function statusBadgeClass(): string
    {
        return (string) config('appmanager.installation_status_badges.'.$this->status, 'bg-secondary-subtle text-secondary');
    }

    public function w3app(): BelongsTo
    {
        return $this->belongsTo(W3app::class, 'w3app_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(W3appVersion::class, 'w3app_version_id');
    }
}