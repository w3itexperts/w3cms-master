<?php

namespace Modules\AppManager\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThemePreset extends AppModel
{
    protected $table = 'theme_presets';

    protected $fillable = [
        'w3app_id',
        'title',
        'preview_image',
        'demo_link',
        'preset_data_xml',
        'sort_order',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function w3app(): BelongsTo
    {
        return $this->belongsTo(W3app::class, 'w3app_id');
    }
}