<?php

namespace Modules\AppManager\App\Support;

use Illuminate\Support\Facades\Schema;

class W3appSchema
{
    public static function parentForeignKey(): string
    {
        if (Schema::hasColumn('w3apps', 'parent_id')) {
            return 'parent_id';
        }

        return 'parent_w3app_id';
    }

    public static function hasExcerpt(): bool
    {
        return Schema::hasColumn('w3apps', 'excerpt');
    }

    public static function authorsHaveUserId(): bool
    {
        return Schema::hasColumn('w3app_authors', 'user_id');
    }
}