<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class W3appDependency extends AppModel
{
    protected $table = 'w3app_dependencies';

    protected $fillable = [
        'w3app_id',
        'dependency_w3app_id',
        'dependency_type',
        'minimum_version',
        'maximum_version',
        'notes',
    ];

    public function w3app(): BelongsTo
    {
        return $this->belongsTo(W3app::class, 'w3app_id');
    }

    public function dependencyW3app(): BelongsTo
    {
        return $this->belongsTo(W3app::class, 'dependency_w3app_id');
    }

    public function typeLabel(): string
    {
        return config('appmanager.dependency_type.'.$this->dependency_type, $this->dependency_type);
    }

    public function typeBadgeClass(): string
    {
        return config('appmanager.dependency_type_badges.'.$this->dependency_type, 'bg-secondary-subtle text-secondary');
    }
}