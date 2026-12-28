<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class W3appLike extends AppModel
{
    protected $table = 'w3app_likes';

    public $timestamps = false;

    protected $fillable = [
        'w3app_id',
        'user_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function w3app(): BelongsTo
    {
        return $this->belongsTo(W3app::class, 'w3app_id');
    }
}