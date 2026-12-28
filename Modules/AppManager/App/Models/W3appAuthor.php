<?php

namespace Modules\AppManager\App\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class W3appAuthor extends AppModel
{
    protected $table = 'w3app_authors';

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'website',
        'company',
        'avatar',
        'bio',
        'author_type',
        'verification_status',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function w3apps(): HasMany
    {
        return $this->hasMany(W3app::class, 'author_id');
    }
}
