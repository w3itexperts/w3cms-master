<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class W3appFile extends AppModel
{
    protected $table = 'w3app_files';

    protected $fillable = [
        'w3app_id',
        'w3app_version_id',
        'title',
        'detail',
        'file',
        'size',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * @return list<string>
     */
    public static function typeKeys(): array
    {
        return array_keys(config('appmanager.file_types', []));
    }

    public function typeLabel(): string
    {
        $type = (string) $this->type;

        return (string) config('appmanager.file_types.'.$type, $type !== '' ? $type : '—');
    }

    public function typeBadgeClass(): string
    {
        return (string) config('appmanager.file_type_badges.'.$this->type, 'bg-light text-muted');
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
