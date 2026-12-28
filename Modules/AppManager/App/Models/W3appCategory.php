<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class W3appCategory extends AppModel
{
    protected $table = 'w3app_categories';

    protected $fillable = [
        'parent_id',
        'code',
        'title',
        'slug',
        'category_scope',
        'description',
        'icon',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function w3apps(): BelongsToMany
    {
        return $this->belongsToMany(W3app::class, 'w3app_category_map', 'category_id', 'w3app_id')
            ->withPivot(['is_primary', 'sort_order']);
    }
}