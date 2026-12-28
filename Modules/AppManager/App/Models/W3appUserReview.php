<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class W3appUserReview extends AppModel
{
    protected $table = 'w3app_user_reviews';

    protected $fillable = [
        'w3app_id',
        'user_id',
        'rating',
        'title',
        'review',
        'status',
        'is_verified_purchase',
        'helpful_count',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'status' => 'integer',
            'is_verified_purchase' => 'boolean',
            'helpful_count' => 'integer',
        ];
    }

    public function w3app(): BelongsTo
    {
        return $this->belongsTo(W3app::class, 'w3app_id');
    }

    public function reviewAuthor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function statusLabel(): string
    {
        return config('appmanager.user_review_status.'.$this->status, (string) $this->status);
    }

    public function statusBadgeClass(): string
    {
        return config('appmanager.user_review_status_badges.'.$this->status, 'bg-secondary-subtle text-secondary');
    }
}